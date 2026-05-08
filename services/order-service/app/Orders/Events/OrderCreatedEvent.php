<?php declare(strict_types=1);

namespace App\Orders\Events;

use Platform\Shared\Events\DomainEvent;

class OrderCreatedEvent implements DomainEvent
{
    public string $eventName = 'order.created';

    public function __construct(
        public readonly string $userId,
        public readonly string $equipmentId,
        public readonly string $totalPrice,
    ) {
    }

    public function getEventName(): string
    {
        return $this->eventName;
    }

    public function getPayload(): array
    {
        return [
            'user_id' => $this->userId,
            'equipment_id' => $this->equipmentId,
            'total_price' => $this->totalPrice,
        ];
    }
}
