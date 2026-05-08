<?php

declare(strict_types=1);

namespace Platform\Shared\Events;

interface EventPublisher
{
    public function publish(DomainEvent $event): void;

    /**
     * @param DomainEvent[] $events
     */
    public function publishBatch(array $events): void;
}
