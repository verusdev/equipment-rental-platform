<?php

declare(strict_types=1);

return [
    'default' => env('QUEUE_CONNECTION', 'rabbitmq'),

    'connections' => [
        'rabbitmq' => [
            'driver' => 'rabbitmq',
            'hosts' => [
                [
                    'host' => env('RABBITMQ_HOST', 'rabbitmq'),
                    'port' => (int) env('RABBITMQ_PORT', 5672),
                    'user' => env('RABBITMQ_USER', 'platform'),
                    'password' => env('RABBITMQ_PASS', 'platform_secret'),
                    'vhost' => env('RABBITMQ_VHOST', '/'),
                ],
            ],
            'options' => [
                'ssl_options' => [
                    'cafile' => env('RABBITMQ_SSL_CAFILE'),
                    'local_cert' => env('RABBITMQ_SSL_LOCALCERT'),
                    'local_key' => env('RABBITMQ_SSL_LOCALKEY'),
                ],
            ],
            'queue' => env('RABBITMQ_QUEUE', 'billing'),
            'queue_params' => [
                'passive' => false,
                'durable' => true,
                'exclusive' => false,
                'auto_delete' => false,
            ],
            'exchange_params' => [
                'name' => 'platform_events',
                'type' => 'topic',
                'passive' => false,
                'durable' => true,
                'auto_delete' => false,
            ],
            'retry_after' => 90,
            'block_for' => null,
        ],

        'sync' => [
            'driver' => 'sync',
        ],
    ],

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'pgsql'),
        'table' => 'failed_jobs',
    ],
];
