<?php

namespace App\Shared\Enums;

enum OrderStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case WaitingCustomer = 'waiting_customer';
    case Quoted = 'quoted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::UnderReview => 'Under Review',
            self::WaitingCustomer => 'Waiting Customer',
            self::Quoted => 'Quoted',
            self::Accepted => 'Accepted',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Submitted => 'bg-slate-100 text-slate-700 border-slate-200',
            self::UnderReview => 'bg-amber-50 text-amber-700 border-amber-200',
            self::WaitingCustomer => 'bg-sky-50 text-sky-700 border-sky-200',
            self::Quoted => 'bg-teal-50 text-teal-700 border-teal-200',
            self::Accepted => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::Rejected => 'bg-rose-50 text-rose-700 border-rose-200',
            self::Cancelled => 'bg-zinc-100 text-zinc-600 border-zinc-200',
        };
    }

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Submitted => [self::UnderReview, self::Rejected, self::Cancelled],
            self::UnderReview => [self::WaitingCustomer, self::Quoted, self::Rejected, self::Cancelled],
            self::WaitingCustomer => [self::UnderReview, self::Quoted, self::Cancelled],
            self::Quoted => [self::Accepted, self::UnderReview, self::Rejected, self::Cancelled],
            self::Accepted => [],
            self::Rejected => [],
            self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
