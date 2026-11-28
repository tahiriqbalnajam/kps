<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Subscription state of a school, computed from its row in the central `databases` table.
 *
 * subscription_ends_at NULL = no expiry. After the end date the school gets `grace_days`
 * of access with a warning, then it is blocked (web and API).
 */
class SchoolSubscription
{
    public const UNLIMITED = 'unlimited';

    public const ACTIVE = 'active';

    public const GRACE = 'grace';

    public const EXPIRED = 'expired';

    /** Show the "expires soon" warning this many days before the end date. */
    public const WARN_DAYS = 7;

    public function __construct(
        public readonly ?Carbon $endsAt,
        public readonly int $graceDays,
    ) {}

    public static function fromRow(?object $row): self
    {
        $endsAt = ! empty($row->subscription_ends_at ?? null)
            ? Carbon::parse($row->subscription_ends_at)->startOfDay()
            : null;

        return new self($endsAt, (int) ($row->grace_days ?? 0));
    }

    public function status(): string
    {
        if (! $this->endsAt) {
            return self::UNLIMITED;
        }

        $today = Carbon::today();

        if ($today->lte($this->endsAt)) {
            return self::ACTIVE;
        }

        return $today->lte($this->lockDate()) ? self::GRACE : self::EXPIRED;
    }

    public function isBlocked(): bool
    {
        return $this->status() === self::EXPIRED;
    }

    /** Last day the school can still log in (end date + grace). */
    public function lockDate(): ?Carbon
    {
        return $this->endsAt?->copy()->addDays($this->graceDays);
    }

    /** Days until the end date (negative once passed). */
    public function daysLeft(): ?int
    {
        return $this->endsAt ? (int) Carbon::today()->diffInDays($this->endsAt, false) : null;
    }

    /** Warning text for the in-app banner, or null when no warning is needed. */
    public function warning(): ?string
    {
        $status = $this->status();

        if ($status === self::GRACE) {
            return 'Your subscription expired on '.$this->endsAt->format('d M Y')
                .'. Access will be blocked after '.$this->lockDate()->format('d M Y')
                .'. Please call '.config('app.support_phone').' to renew.';
        }

        if ($status === self::ACTIVE && $this->daysLeft() <= self::WARN_DAYS) {
            $days = $this->daysLeft();

            return 'Your subscription expires '
                .($days === 0 ? 'today' : 'in '.$days.' day'.($days === 1 ? '' : 's'))
                .' ('.$this->endsAt->format('d M Y').'). Please call '.config('app.support_phone').' to renew.';
        }

        return null;
    }
}
