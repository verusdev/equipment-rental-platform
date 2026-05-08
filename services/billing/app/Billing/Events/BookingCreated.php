<?php

declare(strict_types=1);

namespace App\Billing\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BookingCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $bookingId,
        public string $userId,
        public string $equipmentId,
        public string $totalPrice,
        public string $deposit,
        public string $startsAt,
        public string $endsAt,
    ) {}
}
