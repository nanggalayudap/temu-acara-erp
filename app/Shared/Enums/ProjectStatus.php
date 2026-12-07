<?php

namespace App\Shared\Enums;

enum ProjectStatus: string
{
    case Planned = 'planned';
    case Ongoing = 'ongoing';
    case OnHold = 'on_hold';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Planned',
            self::Ongoing => 'Ongoing',
            self::OnHold => 'On Hold',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Planned => 'bg-slate-100 text-slate-700 border-slate-200',
            self::Ongoing => 'bg-teal-50 text-teal-700 border-teal-200',
            self::OnHold => 'bg-amber-50 text-amber-700 border-amber-200',
            self::Completed => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::Cancelled => 'bg-rose-50 text-rose-700 border-rose-200',
        };
    }

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Planned => [self::Ongoing, self::OnHold, self::Cancelled],
            self::Ongoing => [self::OnHold, self::Completed, self::Cancelled],
            self::OnHold => [self::Ongoing, self::Cancelled],
            self::Completed => [],
            self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
