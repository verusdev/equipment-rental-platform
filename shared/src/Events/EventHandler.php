<?php

declare(strict_types=1);

namespace Platform\Shared\Events;

/**
 * @template TEvent of DomainEvent
 */
interface EventHandler
{
    /**
     * @return class-string<TEvent>
     */
    public static function handles(): string;

    /**
     * @param TEvent $event
     */
    public function handle(DomainEvent $event): void;
}
