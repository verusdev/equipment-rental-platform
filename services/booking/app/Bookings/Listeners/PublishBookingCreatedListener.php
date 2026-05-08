<?php

declare(strict_types=1);

namespace App\Bookings\Listeners;

use App\Bookings\Events\BookingCreated;
use Platform\Shared\Events\EventPublisher;

readonly class PublishBookingCreatedListener
{
    public function __construct(
        private EventPublisher $publisher,
    ) {}

    public function handle(BookingCreated $event): void
    {
        $this->publisher->publish(
            new \App\Bookings\Integration\BookingCreatedDomainEvent(
                aggregateId: $event->bookingId(),
                userId: $event->booking->user_id,
                equipmentId: $event->booking->equipment_id,
                totalPrice: $event->booking->total_price,
                startsAt: $event->booking->starts_at,
                endsAt: $event->booking->ends_at,
                status: $event->booking->status->value,
            ),
        );
    }
}
