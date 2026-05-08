<?php

declare(strict_types=1);

return [
    'host' => env('RABBITMQ_HOST', 'rabbitmq'),
    'port' => (int) env('RABBITMQ_PORT', 5672),
    'user' => env('RABBITMQ_USER', 'platform'),
    'password' => env('RABBITMQ_PASS', ''),
    'exchange' => env('RABBITMQ_EXCHANGE', 'platform_events'),
];
