<?php

declare(strict_types=1);

namespace App\Users\Events;

use Platform\Shared\Events\DomainEvent;

final readonly class UserCreatedEvent implements DomainEvent
{
    public function __construct(
        private string $aggregateId,
        private string $email,
        private string $firstName,
        private string $lastName,
    ) {}

    public function eventName(): string
    {
        return 'user.created';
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
            'email' => $this->email,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
        ];
    }
}
