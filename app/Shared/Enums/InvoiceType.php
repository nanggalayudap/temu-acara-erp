<?php

namespace App\Shared\Enums;

enum InvoiceType: string
{
    case DownPayment = 'dp';
    case Progress = 'progress';
    case FinalSettlement = 'final';

    public function label(): string
    {
        return match ($this) {
            self::DownPayment => 'Down Payment (DP)',
            self::Progress => 'Progress / Termin',
            self::FinalSettlement => 'Pelunasan',
        };
    }
}
