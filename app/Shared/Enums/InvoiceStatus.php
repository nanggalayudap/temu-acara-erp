<?php

namespace App\Shared\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Overdue = 'overdue';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Issued => 'Issued',
            self::PartiallyPaid => 'Partially Paid',
            self::Paid => 'Paid',
            self::Overdue => 'Overdue',
            self::Void => 'Void',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-700 border-slate-200',
            self::Issued => 'bg-sky-50 text-sky-700 border-sky-200',
            self::PartiallyPaid => 'bg-amber-50 text-amber-700 border-amber-200',
            self::Paid => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::Overdue => 'bg-rose-50 text-rose-700 border-rose-200',
            self::Void => 'bg-zinc-100 text-zinc-500 border-zinc-200',
        };
    }

    public function isMutable(): bool
    {
        return $this === self::Draft;
    }
}
