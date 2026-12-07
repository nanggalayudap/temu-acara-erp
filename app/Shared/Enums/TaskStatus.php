<?php

namespace App\Shared\Enums;

enum TaskStatus: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Blocked = 'blocked';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Todo => 'To Do',
            self::InProgress => 'In Progress',
            self::Blocked => 'Blocked',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Todo => 'bg-slate-100 text-slate-700 border-slate-200',
            self::InProgress => 'bg-sky-50 text-sky-700 border-sky-200',
            self::Blocked => 'bg-amber-50 text-amber-700 border-amber-200',
            self::Completed => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::Cancelled => 'bg-zinc-100 text-zinc-600 border-zinc-200',
        };
    }
}
