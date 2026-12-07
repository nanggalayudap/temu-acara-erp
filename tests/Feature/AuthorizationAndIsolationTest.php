<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Orders\Actions\CreateOrderAction;
use App\Modules\Quotations\Actions\CreateQuotationAction;
use App\Modules\Quotations\Actions\RespondQuotationAction;
use App\Modules\Quotations\Actions\SendQuotationAction;
use App\Modules\Tasks\Actions\CreateOrUpdateTaskAction;
use App\Modules\Vendors\Actions\SaveVendorAction;
use App\Shared\Enums\TaskPriority;
use App\Shared\Enums\UserRole;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationAndIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_inactive_user_cannot_login_or_access_routes(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@temuacara.test',
            'password' => bcrypt('password'),
            'is_active' => false,
        ]);
        $user->assignRole(UserRole::Customer->value);

        $response = $this->post('/login', [
            'email' => 'inactive@temuacara.test',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_customer_cannot_access_another_customers_order_or_invoice_idor(): void
    {
        $customerA = User::factory()->create(['is_active' => true]);
        $customerA->assignRole(UserRole::Customer->value);

        $customerB = User::factory()->create(['is_active' => true]);
        $customerB->assignRole(UserRole::Customer->value);

        $sales = User::factory()->create(['is_active' => true]);
        $sales->assignRole(UserRole::AdminSales->value);

        $orderA = app(CreateOrderAction::class)->execute($customerA, [
            'event_name' => 'Private Gala A',
            'event_type' => 'Gala',
            'event_date' => now()->addDays(15)->toDateString(),
            'location' => 'Jakarta',
            'estimated_guests' => 80,
        ]);

        $quotationA = app(CreateQuotationAction::class)->execute($orderA, $sales, ['tax_rate' => '0'], [
            ['item_name' => 'Paket Gala', 'unit' => 'paket', 'quantity' => 1, 'unit_price' => '10000000.00'],
        ]);
        app(SendQuotationAction::class)->execute($quotationA, $sales);
        $agreementA = app(RespondQuotationAction::class)->accept($quotationA->fresh(), $customerA);
        $invoiceA = $agreementA->invoices()->first();

        $this->actingAs($customerB)->get(route('orders.show', $orderA))->assertForbidden();
        $this->actingAs($customerB)->get(route('quotations.show', $quotationA))->assertForbidden();
        $this->actingAs($customerB)->get(route('agreements.show', $agreementA))->assertForbidden();
        $this->actingAs($customerB)->get(route('invoices.show', $invoiceA))->assertForbidden();
    }

    public function test_vendor_only_sees_assigned_tasks_and_internal_costs_are_hidden(): void
    {
        $customer = User::factory()->create(['is_active' => true]);
        $customer->assignRole(UserRole::Customer->value);

        $sales = User::factory()->create(['is_active' => true]);
        $sales->assignRole(UserRole::AdminSales->value);

        $ops = User::factory()->create(['is_active' => true]);
        $ops->assignRole(UserRole::OperationsManager->value);

        $vendorUser = User::factory()->create(['is_active' => true]);
        $vendorUser->assignRole(UserRole::Vendor->value);

        $vendor = app(SaveVendorAction::class)->execute([
            'user_id' => $vendorUser->id,
            'company_name' => 'Vendor Lighting A',
            'contact_name' => 'Budi',
            'email' => 'v1@temuacara.test',
            'phone' => '08123456',
            'category' => 'Lighting',
        ]);

        $order = app(CreateOrderAction::class)->execute($customer, [
            'event_name' => 'Music Night',
            'event_type' => 'Concert',
            'event_date' => now()->addDays(20)->toDateString(),
            'location' => 'Bali',
            'estimated_guests' => 300,
        ]);

        $quotation = app(CreateQuotationAction::class)->execute($order, $sales, ['tax_rate' => '0'], [
            ['item_name' => 'Stage & Lighting', 'unit' => 'paket', 'quantity' => 1, 'unit_price' => '30000000.00'],
        ]);
        app(SendQuotationAction::class)->execute($quotation, $sales);
        $agreement = app(RespondQuotationAction::class)->accept($quotation->fresh(), $customer);

        $taskAction = app(CreateOrUpdateTaskAction::class);
        $taskAction->execute($agreement->project, [
            'title' => 'Setup Lighting Rig',
            'priority' => TaskPriority::High->value,
            'assigned_vendor_id' => $vendor->id,
            'estimated_cost' => '18000000.00',
            'vendor_fee' => '12000000.00',
        ], $ops);

        $taskAction->execute($agreement->project, [
            'title' => 'Internal VIP Catering',
            'priority' => TaskPriority::Medium->value,
            'estimated_cost' => '9900000.00',
        ], $ops);

        $response = $this->actingAs($vendorUser)->get(route('projects.show', $agreement->project));
        $response->assertOk();
        $response->assertSee('Setup Lighting Rig');
        $response->assertDontSee('Internal VIP Catering');
        $response->assertDontSee('18.000.000');
    }
}
