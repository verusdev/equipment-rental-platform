<?php

declare(strict_types=1);

namespace App\Bookings\Jobs;

use App\Bookings\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessBookingExpiration implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public string $uniqueId;

    public function __construct(
        public string $bookingId,
    ) {
        $this->uniqueId = 'booking-expiration:' . $bookingId;
    }

    public function uniqueId(): string
    {
        return $this->uniqueId;
    }

    public function handle(): void
    {
        $booking = Booking::find($this->bookingId);

        if ($booking === null) {
            return;
        }

        if ($booking->status !== BookingStatus::PendingPayment) {
            return;
        }

        if ($booking->isExpired()) {
            $booking->transitionTo(BookingStatus::Expired);
        }
    }
}
