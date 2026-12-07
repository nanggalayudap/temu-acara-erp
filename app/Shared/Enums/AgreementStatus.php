<?php

namespace App\Shared\Enums;

enum AgreementStatus: string
{
    case Active = 'active';
    case Amended = 'amended';
    case Completed = 'completed';
    case Terminated = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Amended => 'Amended',
            self::Completed => 'Completed',
            self::Terminated => 'Terminated',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Active => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::Amended => 'bg-teal-50 text-teal-700 border-teal-200',
            self::Completed => 'bg-slate-100 text-slate-700 border-slate-200',
            self::Terminated => 'bg-rose-50 text-rose-700 border-rose-200',
        };
    }
}
