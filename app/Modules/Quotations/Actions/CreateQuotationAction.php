<?php

namespace App\Modules\Quotations\Actions;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Quotations\Models\Quotation;
use App\Modules\Quotations\Models\QuotationItem;
use App\Shared\Enums\OrderStatus;
use App\Shared\Enums\QuotationStatus;
use App\Shared\Exceptions\DomainException;
use App\Shared\Support\AuditLogger;
use App\Shared\Support\DocumentNumberGenerator;
use App\Shared\Support\Money;
use Illuminate\Support\Facades\DB;

class CreateQuotationAction
{
    /**
     * Threshold in IDR cents above which Operations Manager approval is mandatory.
     */
    private const APPROVAL_TOTAL_THRESHOLD_CENTS = 10000000000; // Rp 100.000.000,00

    /**
     * @param  array{discount_amount?: string|int|float|null, discount_reason?: ?string, tax_rate?: string|int|float|null, valid_until?: ?string, notes?: ?string}  $data
     * @param  array<int, array{service_item_id?: ?string, item_name: string, description?: ?string, unit?: string, quantity: string|int|float, unit_price: string|int|float, cost_price?: string|int|float|null}>  $items
     */
    public function execute(Order $order, User $creator, array $data, array $items): Quotation
    {
        if (in_array($order->status, [OrderStatus::Accepted, OrderStatus::Rejected, OrderStatus::Cancelled], true)) {
            throw new DomainException('Quotation tidak dapat dibuat untuk order yang sudah final.');
        }

        if ($items === []) {
            throw new DomainException('Quotation harus memiliki minimal satu item layanan.');
        }

        return DB::transaction(function () use ($order, $creator, $data, $items): Quotation {
            $nextVersion = ((int) Quotation::query()->where('order_id', $order->id)->max('version')) + 1;

            $subtotalCents = 0;
            $preparedItems = [];

            foreach ($items as $index => $item) {
                $itemSubtotal = Money::multiply($item['unit_price'], $item['quantity']);
                $subtotalCents += Money::toCents($itemSubtotal);

                $preparedItems[] = [
                    'service_item_id' => $item['service_item_id'] ?? null,
                    'item_name' => $item['item_name'],
                    'description' => $item['description'] ?? null,
                    'unit' => $item['unit'] ?? 'unit',
                    'quantity' => $item['quantity'],
                    'unit_price' => Money::fromCents(Money::toCents($item['unit_price'])),
                    'cost_price' => Money::fromCents(Money::toCents($item['cost_price'] ?? 0)),
                    'subtotal' => $itemSubtotal,
                    'sort_order' => $index,
                ];
            }

            $subtotal = Money::fromCents($subtotalCents);
            $discountAmount = Money::fromCents(Money::toCents($data['discount_amount'] ?? 0));

            if (Money::compare($discountAmount, $subtotal) > 0) {
                throw new DomainException('Diskon tidak boleh melebihi subtotal quotation.');
            }

            $afterDiscount = Money::subtract($subtotal, $discountAmount);
            $taxRate = (string) ($data['tax_rate'] ?? '11.00');
            $taxAmount = Money::percentage($afterDiscount, $taxRate);
            $totalAmount = Money::add($afterDiscount, $taxAmount);

            $discountCents = Money::toCents($discountAmount);
            $totalCents = Money::toCents($totalAmount);
            $requiresApproval = ($subtotalCents > 0 && ($discountCents * 100) > ($subtotalCents * 10))
                || $totalCents >= self::APPROVAL_TOTAL_THRESHOLD_CENTS;

            $quotation = Quotation::query()->create([
                'order_id' => $order->id,
                'quotation_number' => DocumentNumberGenerator::generate('QT', 'quotations', 'quotation_number'),
                'version' => $nextVersion,
                'status' => QuotationStatus::Draft,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'discount_reason' => $data['discount_reason'] ?? null,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'requires_manager_approval' => $requiresApproval,
                'valid_until' => $data['valid_until'] ?? now()->addDays(14)->toDateString(),
                'notes' => $data['notes'] ?? null,
                'created_by' => $creator->id,
            ]);

            foreach ($preparedItems as $prepared) {
                QuotationItem::query()->create(array_merge($prepared, [
                    'quotation_id' => $quotation->id,
                ]));
            }

            AuditLogger::log('quotation.created', $quotation, null, [
                'quotation_number' => $quotation->quotation_number,
                'version' => $quotation->version,
                'total_amount' => $quotation->total_amount,
                'requires_manager_approval' => $quotation->requires_manager_approval,
            ], $creator->id);

            return $quotation->fresh(['items']);
        });
    }
}
