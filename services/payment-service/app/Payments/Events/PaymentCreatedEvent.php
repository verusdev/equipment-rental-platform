<?php

declare(strict_types=1);

namespace App\Payments\Events;

use Platform\Shared\Events\DomainEvent;

class PaymentCreatedEvent implements DomainEvent
{
    public string $eventName = 'payment.created';

    public function __construct(
        public readonly string $paymentId,
        public readonly string $orderId,
        public readonly string $amount,
        public readonly string $currency,
        public readonly string $provider,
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
            'amount' => $this->amount,
            'currency' => $this->currency,
            'provider' => $this->provider,
        ];
    }
}
