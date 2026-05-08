<?php

declare(strict_types=1);

namespace App\Billing\Integration;

use Platform\Shared\Events\DomainEvent;

final readonly class PaymentFailedDomainEvent implements DomainEvent
{
    public function __construct(
        private string $aggregateId,
        private string $invoiceId,
        private string $bookingId,
        private string $reason,
    ) {}

    public function eventName(): string
    {
        return 'payment.failed';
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
            'invoice_id' => $this->invoiceId,
            'booking_id' => $this->bookingId,
            'reason' => $this->reason,
        ];
    }
}
