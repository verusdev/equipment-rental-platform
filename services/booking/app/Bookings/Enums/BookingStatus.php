<?php

declare(strict_types=1);

namespace App\Bookings\Enums;

enum BookingStatus: string
{
    case Draft = 'draft';
    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case Active = 'active';
    case Returned = 'returned';
    case Closed = 'closed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function canTransitionTo(self $status): bool
    {
        return match ($this) {
            self::Draft => in_array($status, [self::PendingPayment, self::Cancelled]),
            self::PendingPayment => in_array($status, [self::Confirmed, self::Cancelled, self::Expired]),
            self::Confirmed => in_array($status, [self::Active, self::Cancelled]),
            self::Active => $status === self::Returned,
            self::Returned => $status === self::Closed,
            self::Closed, self::Cancelled, self::Expired => false,
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Closed, self::Cancelled, self::Expired], true);
    }
}
