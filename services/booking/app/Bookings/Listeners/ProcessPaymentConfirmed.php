<?php

declare(strict_types=1);

namespace App\Bookings\Listeners;

use App\Bookings\Enums\BookingStatus;
use App\Models\Booking;

readonly class ProcessPaymentConfirmed
{
    public function handle(array $payload): void
    {
        $bookingId = $payload['booking_id'];

        $booking = Booking::find($bookingId);

        if ($booking === null) {
            return;
        }

        if ($booking->status === BookingStatus::PendingPayment) {
            $booking->transitionTo(BookingStatus::Confirmed);
        }
    }
}
