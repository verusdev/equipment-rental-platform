<?php

declare(strict_types=1);

namespace Tests;

use Pest\PendingObjects\TestCall;

function test(string $name = null, callable $closure = null): TestCall
{
    return \Pest\test()->withName($name)->withClosure($closure);
}
