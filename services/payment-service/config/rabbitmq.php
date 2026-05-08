<?php

declare(strict_types=1);

return [
    'host' => env('RABBITMQ_HOST', 'localhost'),
    'port' => env('RABBITMQ_PORT', 5672),
    'vhost' => env('RABBITMQ_VHOST', '/'),
    'login' => env('RABBITMQ_LOGIN', 'guest'),
    'password' => env('RABBITMQ_PASSWORD', 'guest'),
    'queue' => env('RABBITMQ_QUEUE', 'default'),
    'exchange' => env('RABBITMQ_EXCHANGE', 'platform-events'),
    'exchange_type' => env('RABBITMQ_EXCHANGE_TYPE', 'topic'),
    'routing_key' => env('RABBITMQ_ROUTING_KEY', '#'),
];
