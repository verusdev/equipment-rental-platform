<?php

declare(strict_types=1);

namespace App\Bookings\Integration;

use Platform\Shared\Events\DomainEvent;

final readonly class BookingCreatedDomainEvent implements DomainEvent
{
    public function __construct(
        private string $aggregateId,
        private string $userId,
        private string $equipmentId,
        private string $totalPrice,
        private \DateTimeImmutable $startsAt,
        private \DateTimeImmutable $endsAt,
        private string $status,
    ) {}

    public function eventName(): string
    {
        return 'booking.created';
    }

    public function aggregateId(): string
    {
        return $this->aggregateId;
    }

    public function occurredAt(): \DateTimeImmutable
    {
        return now()->toImmutable();
    }

    public function payload(): array
    {
        return [
            'user_id' => $this->userId,
            'equipment_id' => $this->equipmentId,
            'total_price' => $this->totalPrice,
            'starts_at' => $this->startsAt->format(DATE_ATOM),
            'ends_at' => $this->endsAt->format(DATE_ATOM),
            'status' => $this->status,
        ];
    }
}
