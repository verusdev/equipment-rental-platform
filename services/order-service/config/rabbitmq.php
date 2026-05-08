<?php declare(strict_types=1);

return [
    'default' => env('RABBITMQ_CONNECTION', 'rabbitmq'),

    'connections' => [
        'rabbitmq' => [
            'driver' => 'rabbitmq',
            'host' => env('RABBITMQ_HOST', '127.0.0.1'),
            'port' => env('RABBITMQ_PORT', 5672),
            'user' => env('RABBITMQ_USER', 'guest'),
            'password' => env('RABBITMQ_PASSWORD', 'guest'),
            'vhost' => env('RABBITMQ_VHOST', '/'),
            'queue' => env('RABBITMQ_QUEUE', 'orders'),
            'options' => [
                'exchange' => [
                    'name' => env('RABBITMQ_EXCHANGE', 'orders'),
                    'type' => env('RABBITMQ_EXCHANGE_TYPE', 'direct'),
                ],
            ],
        ],
    ],
];
