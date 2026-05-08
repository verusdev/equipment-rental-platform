<?php

declare(strict_types=1);

namespace Platform\Shared\Events;

interface DomainEvent
{
    public function eventName(): string;

    public function aggregateId(): string;

    public function occurredAt(): \DateTimeImmutable;

    public function payload(): array;
}
