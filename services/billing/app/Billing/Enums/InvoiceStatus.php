<?php

declare(strict_types=1);

namespace App\Billing\Enums;

enum InvoiceStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Overdue = 'overdue';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function isTerminal(): bool
    {
        return in_array($this, [self::Paid, self::Cancelled, self::Refunded], true);
    }
}
