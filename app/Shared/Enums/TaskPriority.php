<?php

namespace App\Shared\Enums;

enum TaskPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Urgent = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Medium => 'Medium',
            self::High => 'High',
            self::Urgent => 'Urgent',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Low => 'bg-zinc-100 text-zinc-600 border-zinc-200',
            self::Medium => 'bg-slate-100 text-slate-700 border-slate-200',
            self::High => 'bg-amber-50 text-amber-700 border-amber-200',
            self::Urgent => 'bg-rose-50 text-rose-700 border-rose-200',
        };
    }
}
