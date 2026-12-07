<?php

namespace App\Modules\Agreements\Actions;

use App\Models\User;
use App\Modules\Agreements\Models\Agreement;
use App\Modules\Finance\Actions\CreateInvoiceAction;
use App\Modules\Projects\Models\Project;
use App\Modules\Quotations\Models\Quotation;
use App\Shared\Enums\AgreementStatus;
use App\Shared\Enums\InvoiceType;
use App\Shared\Enums\ProjectStatus;
use App\Shared\Support\AuditLogger;
use App\Shared\Support\DocumentNumberGenerator;
use App\Shared\Support\Money;
use Illuminate\Support\Facades\DB;

class CreateAgreementFromQuotationAction
{
    public function __construct(
        private readonly CreateInvoiceAction $createInvoice,
    ) {}

    /**
     * @param  array<string, mixed>  $acceptanceMetadata
     */
    public function execute(Quotation $quotation, User $acceptedBy, array $acceptanceMetadata = []): Agreement
    {
        return DB::transaction(function () use ($quotation, $acceptedBy, $acceptanceMetadata): Agreement {
            $order = $quotation->order;
            $dpPercentage = '30.00';
            $dpAmount = Money::percentage($quotation->total_amount, $dpPercentage);

            $terms = "1. Lingkup layanan mengacu pada Quotation {$quotation->quotation_number} versi {$quotation->version}.\n"
                ."2. Pembayaran Uang Muka (DP) sebesar {$dpPercentage}% (".Money::formatIdr($dpAmount).") wajib diverifikasi sebelum proyek dimulai.\n"
                ."3. Perubahan lingkup atau nilai setelah perjanjian aktif hanya dapat dilakukan melalui adendum resmi.\n"
                .'4. Pembatalan sepihak mengikuti ketentuan penalti pada syarat dan ketentuan Temu Acara.';

            $agreement = Agreement::query()->create([
                'agreement_number' => DocumentNumberGenerator::generate('AGR', 'agreements', 'agreement_number'),
                'order_id' => $order->id,
                'quotation_id' => $quotation->id,
                'quotation_version' => $quotation->version,
                'customer_id' => $order->customer_id,
                'status' => AgreementStatus::Active,
                'total_amount' => $quotation->total_amount,
                'dp_percentage' => $dpPercentage,
                'dp_amount' => $dpAmount,
                'terms_and_conditions' => $terms,
                'accepted_by' => $acceptedBy->id,
                'accepted_at' => now(),
                'acceptance_metadata' => array_merge([
                    'ip' => app()->bound('request') ? request()->ip() : null,
                    'user_agent' => app()->bound('request') ? request()->userAgent() : null,
                    'accepted_at_iso' => now()->toIso8601String(),
                ], $acceptanceMetadata),
            ]);

            $project = Project::query()->create([
                'project_number' => DocumentNumberGenerator::generate('PRJ', 'projects', 'project_number'),
                'agreement_id' => $agreement->id,
                'name' => $order->event_name,
                'event_date' => $order->event_date,
                'event_end_date' => $order->event_end_date,
                'location' => $order->location,
                'status' => ProjectStatus::Planned,
                'dp_verified' => false,
                'progress_percentage' => 0,
            ]);

            // Auto-issue initial DP invoice
            $this->createInvoice->execute($agreement, $acceptedBy, [
                'type' => InvoiceType::DownPayment->value,
                'subtotal' => $dpAmount,
                'tax_amount' => '0.00',
                'due_date' => now()->addDays(7)->toDateString(),
                'notes' => "Tagihan DP {$dpPercentage}% untuk Perjanjian {$agreement->agreement_number}.",
                'issue_immediately' => true,
            ]);

            AuditLogger::log('agreement.created', $agreement, null, [
                'agreement_number' => $agreement->agreement_number,
                'quotation_id' => $quotation->id,
                'quotation_version' => $quotation->version,
                'project_id' => $project->id,
            ], $acceptedBy->id);

            return $agreement->fresh(['project', 'invoices']);
        });
    }
}
