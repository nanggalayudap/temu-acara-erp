<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Agreements\Actions\ManageAmendmentAction;
use App\Modules\Catalog\Actions\SaveServiceCategoryAction;
use App\Modules\Catalog\Actions\SaveServiceItemAction;
use App\Modules\Finance\Actions\IssueInvoiceAction;
use App\Modules\Finance\Actions\RecordPaymentAction;
use App\Modules\Finance\Actions\VerifyPaymentAction;
use App\Modules\Finance\Actions\VoidInvoiceAction;
use App\Modules\Orders\Actions\CreateOrderAction;
use App\Modules\Projects\Actions\TransitionProjectStatusAction;
use App\Modules\Quotations\Actions\ApproveQuotationAction;
use App\Modules\Quotations\Actions\CreateQuotationAction;
use App\Modules\Quotations\Actions\RespondQuotationAction;
use App\Modules\Quotations\Actions\SendQuotationAction;
use App\Modules\Reviews\Actions\SubmitReviewAction;
use App\Modules\Tasks\Actions\CreateOrUpdateTaskAction;
use App\Shared\Enums\InvoiceStatus;
use App\Shared\Enums\OrderStatus;
use App\Shared\Enums\ProjectStatus;
use App\Shared\Enums\QuotationStatus;
use App\Shared\Enums\TaskPriority;
use App\Shared\Enums\UserRole;
use App\Shared\Exceptions\CircularDependencyException;
use App\Shared\Exceptions\DomainException;
use App\Shared\Exceptions\ImmutableDocumentException;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TemuAcaraFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $sales;

    private User $opsManager;

    private User $finance;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->customer = User::factory()->create(['is_active' => true]);
        $this->customer->assignRole(UserRole::Customer->value);

        $this->sales = User::factory()->create(['is_active' => true]);
        $this->sales->assignRole(UserRole::AdminSales->value);

        $this->opsManager = User::factory()->create(['is_active' => true]);
        $this->opsManager->assignRole(UserRole::OperationsManager->value);

        $this->finance = User::factory()->create(['is_active' => true]);
        $this->finance->assignRole(UserRole::Finance->value);
    }

    public function test_end_to_end_order_to_review_and_dp_prerequisite(): void
    {
        $category = app(SaveServiceCategoryAction::class)->execute(['name' => 'Corporate']);
        $item = app(SaveServiceItemAction::class)->execute([
            'category_id' => $category->id,
            'sku' => 'SVC-100',
            'name' => 'Full Event Production',
            'unit' => 'paket',
            'unit_price' => '100000000.00',
            'cost_price' => '70000000.00',
        ]);

        // 1. Order created
        $order = app(CreateOrderAction::class)->execute($this->customer, [
            'event_name' => 'Annual Tech Expo',
            'event_type' => 'Conference',
            'event_date' => now()->addDays(30)->toDateString(),
            'location' => 'Jakarta Convention Center',
            'estimated_guests' => 500,
        ]);
        $this->assertSame(OrderStatus::Submitted, $order->status);

        // 2. Quotation v1 (>= 100M requires manager approval)
        $quotation = app(CreateQuotationAction::class)->execute($order, $this->sales, [
            'discount_amount' => '15000000.00',
            'discount_reason' => 'Diskon khusus 15%',
            'tax_rate' => '11.00',
        ], [
            [
                'service_item_id' => $item->id,
                'item_name' => $item->name,
                'unit' => $item->unit,
                'quantity' => 1,
                'unit_price' => '100000000.00',
                'cost_price' => '70000000.00',
            ],
        ]);

        $this->assertTrue($quotation->requires_manager_approval);
        $this->assertSame('94350000.00', $quotation->total_amount);

        // Cannot send before manager approval
        try {
            app(SendQuotationAction::class)->execute($quotation, $this->sales);
            $this->fail('Expected DomainException before manager approval.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        // Manager approves and sales sends
        app(ApproveQuotationAction::class)->execute($quotation, $this->opsManager);
        app(SendQuotationAction::class)->execute($quotation->fresh(), $this->sales);
        $this->assertSame(QuotationStatus::Sent, $quotation->fresh()->status);

        // Catalog price change does NOT mutate existing quotation snapshot
        app(SaveServiceItemAction::class)->execute([
            'category_id' => $category->id,
            'sku' => 'SVC-100',
            'name' => 'Full Event Production',
            'unit' => 'paket',
            'unit_price' => '150000000.00',
            'cost_price' => '90000000.00',
        ], $item);
        $this->assertSame('100000000.00', $quotation->items()->first()->unit_price);

        // 3. Customer accepts -> atomic Agreement + Project (planned) + DP Invoice (issued)
        $agreement = app(RespondQuotationAction::class)->accept($quotation->fresh(), $this->customer);
        $this->assertSame(QuotationStatus::Accepted, $quotation->fresh()->status);
        $this->assertSame(OrderStatus::Accepted, $order->fresh()->status);
        $this->assertSame('28305000.00', $agreement->dp_amount);

        // Accepted quotation is immutable
        $this->expectException(ImmutableDocumentException::class);
        app(RespondQuotationAction::class)->requestRevision($quotation->fresh(), $this->customer, 'Coba ubah');
    }

    public function test_dp_verification_unlocks_project_and_idempotent_payments(): void
    {
        $order = app(CreateOrderAction::class)->execute($this->customer, [
            'event_name' => 'Launch Event',
            'event_type' => 'Launch',
            'event_date' => now()->addDays(20)->toDateString(),
            'location' => 'Bandung',
            'estimated_guests' => 100,
        ]);

        $quotation = app(CreateQuotationAction::class)->execute($order, $this->sales, [
            'tax_rate' => '0.00',
        ], [
            [
                'item_name' => 'Paket Launch',
                'unit' => 'paket',
                'quantity' => 1,
                'unit_price' => '50000000.00',
            ],
        ]);

        app(SendQuotationAction::class)->execute($quotation, $this->sales);
        $agreement = app(RespondQuotationAction::class)->accept($quotation->fresh(), $this->customer);
        $project = $agreement->project;
        $dpInvoice = $agreement->invoices()->first();

        // Project cannot transition to ongoing before DP verified
        try {
            app(TransitionProjectStatusAction::class)->execute($project, ProjectStatus::Ongoing, $this->opsManager);
            $this->fail('Expected DomainException when DP is not verified.');
        } catch (DomainException) {
            $this->assertSame(ProjectStatus::Planned, $project->fresh()->status);
        }

        // Issued invoice cannot be re-issued
        try {
            app(IssueInvoiceAction::class)->execute($dpInvoice, $this->finance);
            $this->fail('Expected ImmutableDocumentException on already issued invoice.');
        } catch (ImmutableDocumentException) {
            $this->assertTrue(true);
        }

        // Record DP payment (idempotent on payment_reference)
        $payment1 = app(RecordPaymentAction::class)->execute($dpInvoice, $this->customer, [
            'payment_reference' => 'TRX-BCA-998877',
            'amount' => '15000000.00',
            'payment_method' => 'Transfer BCA',
            'payment_date' => now()->toDateString(),
        ]);
        $payment2 = app(RecordPaymentAction::class)->execute($dpInvoice, $this->customer, [
            'payment_reference' => 'TRX-BCA-998877',
            'amount' => '15000000.00',
            'payment_method' => 'Transfer BCA',
            'payment_date' => now()->toDateString(),
        ]);
        $this->assertSame($payment1->id, $payment2->id);

        // Verify DP payment -> invoice Paid & project.dp_verified = true
        app(VerifyPaymentAction::class)->verify($payment1, $this->finance);
        $this->assertSame(InvoiceStatus::Paid, $dpInvoice->fresh()->status);
        $this->assertSame('0.00', $dpInvoice->fresh()->balance_due);
        $this->assertTrue($project->fresh()->dp_verified);

        // Now project can start and complete, then accept customer review
        app(TransitionProjectStatusAction::class)->execute($project->fresh(), ProjectStatus::Ongoing, $this->opsManager);
        $this->assertSame(ProjectStatus::Ongoing, $project->fresh()->status);

        app(TransitionProjectStatusAction::class)->execute($project->fresh(), ProjectStatus::Completed, $this->opsManager);
        $review = app(SubmitReviewAction::class)->execute($project->fresh(), $this->customer, [
            'overall_rating' => 5,
            'comment' => 'Acara berjalan sangat lancar.',
        ]);
        $this->assertSame(5, $review->overall_rating);

        // PDF Export endpoint works
        $this->actingAs($this->customer)
            ->get(route('agreements.pdf', $agreement))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Invoice PDF + QR verification signed URL work
        $this->actingAs($this->customer)
            ->get(route('invoices.pdf', $dpInvoice))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $signedVerifyUrl = URL::signedRoute('invoices.verify', ['invoice' => $dpInvoice->id]);
        $this->get($signedVerifyUrl)->assertOk()->assertSee($dpInvoice->invoice_number);
        $this->get(route('invoices.verify', ['invoice' => $dpInvoice->id]))->assertForbidden();
    }

    public function test_agreement_amendment_and_task_cycle_prevention(): void
    {
        $order = app(CreateOrderAction::class)->execute($this->customer, [
            'event_name' => 'Gala Dinner',
            'event_type' => 'Gala',
            'event_date' => now()->addDays(25)->toDateString(),
            'location' => 'Surabaya',
            'estimated_guests' => 120,
        ]);

        $quotation = app(CreateQuotationAction::class)->execute($order, $this->sales, ['tax_rate' => '0'], [
            ['item_name' => 'Dekorasi', 'unit' => 'paket', 'quantity' => 1, 'unit_price' => '20000000.00'],
        ]);
        app(SendQuotationAction::class)->execute($quotation, $this->sales);
        $agreement = app(RespondQuotationAction::class)->accept($quotation->fresh(), $this->customer);

        // Amendment updates agreement total cleanly
        $amendment = app(ManageAmendmentAction::class)->request($agreement, $this->sales, 'Tambah LED Screen', 'Penambahan LED 4x2m', '5000000.00');
        app(ManageAmendmentAction::class)->approve($amendment, $this->opsManager);
        $this->assertSame('25000000.00', $agreement->fresh()->total_amount);

        // Void invoice test
        $dpInvoice = $agreement->invoices()->first();
        app(VoidInvoiceAction::class)->execute($dpInvoice, $this->finance, 'Revisi termin pembayaran');
        $this->assertSame(InvoiceStatus::Void, $dpInvoice->fresh()->status);

        // Task cycle prevention
        $taskAction = app(CreateOrUpdateTaskAction::class);
        $taskA = $taskAction->execute($agreement->project, ['title' => 'Task A', 'priority' => TaskPriority::Medium->value], $this->opsManager);
        $taskB = $taskAction->execute($agreement->project, [
            'title' => 'Task B',
            'priority' => TaskPriority::Medium->value,
            'depends_on_task_id' => $taskA->id,
        ], $this->opsManager);

        $this->expectException(CircularDependencyException::class);
        $taskAction->execute($agreement->project, [
            'title' => 'Task A',
            'priority' => TaskPriority::Medium->value,
            'depends_on_task_id' => $taskB->id,
        ], $this->opsManager, $taskA);
    }
}
