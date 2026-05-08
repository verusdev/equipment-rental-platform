<?php

declare(strict_types=1);

namespace Platform\Shared\Actions;

abstract readonly class Action
{
    abstract public function execute(mixed ...$args): mixed;
}
