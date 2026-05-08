<?php

declare(strict_types=1);

namespace App\Equipment\Events;

use Platform\Shared\Events\DomainEvent;

final readonly class EquipmentCreatedEvent implements DomainEvent
{
    public function __construct(
        private string $aggregateId,
        private string $name,
        private string $categoryId,
        private float $pricePerDay,
    ) {}

    public function eventName(): string
    {
        return 'equipment.created';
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
            'name' => $this->name,
            'category_id' => $this->categoryId,
            'price_per_day' => $this->pricePerDay,
        ];
    }
}
