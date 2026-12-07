<?php

namespace App\Shared\Enums;

enum QuotationStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case RevisionRequested = 'revision_requested';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Sent => 'Sent',
            self::RevisionRequested => 'Revision Requested',
            self::Accepted => 'Accepted',
            self::Rejected => 'Rejected',
            self::Expired => 'Expired',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-700 border-slate-200',
            self::Sent => 'bg-sky-50 text-sky-700 border-sky-200',
            self::RevisionRequested => 'bg-amber-50 text-amber-700 border-amber-200',
            self::Accepted => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::Rejected => 'bg-rose-50 text-rose-700 border-rose-200',
            self::Expired => 'bg-zinc-100 text-zinc-600 border-zinc-200',
        };
    }

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Sent],
            self::Sent => [self::RevisionRequested, self::Accepted, self::Rejected, self::Expired],
            self::RevisionRequested => [self::Expired],
            self::Accepted => [],
            self::Rejected => [],
            self::Expired => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isMutable(): bool
    {
        return $this === self::Draft;
    }
}
