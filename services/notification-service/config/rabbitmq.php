<?php

return [
    'driver' => env('RABBITMQ_DRIVER', 'amqp'),
    'host' => env('RABBITMQ_HOST', 'rabbitmq'),
    'port' => env('RABBITMQ_PORT', 5672),
    'user' => env('RABBITMQ_USER', 'guest'),
    'password' => env('RABBITMQ_PASSWORD', 'guest'),
    'vhost' => env('RABBITMQ_VHOST', '/'),
    'exchange' => env('RABBITMQ_EXCHANGE', 'platform_events'),
    'queue' => env('RABBITMQ_QUEUE', 'notification_service'),
    'prefetch_count' => env('RABBITMQ_PREFETCH_COUNT', 10),
];
