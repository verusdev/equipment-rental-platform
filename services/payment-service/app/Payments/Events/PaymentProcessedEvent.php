<?php

declare(strict_types=1);

namespace App\Payments\Events;

use Platform\Shared\Events\DomainEvent;

class PaymentProcessedEvent implements DomainEvent
{
    public string $eventName = 'payment.processed';

    public function __construct(
        public readonly string $paymentId,
        public readonly string $orderId,
        public readonly string $status,
    ) {
    }

    public function getEventName(): string
    {
        return $this->eventName;
    }

    public function getPayload(): array
    {
        return [
            'payment_id' => $this->paymentId,
            'order_id' => $this->orderId,
            'status' => $this->status,
        ];
    }
}
