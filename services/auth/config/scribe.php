<?php

declare(strict_types=1);

return [
    'theme' => 'default',
    'title' => 'Auth Service API',
    'description' => 'Authentication and user management API',
    'base_url' => env('APP_URL', 'http://localhost:8080'),
    'type' => 'laravel',
    'php_api_examples_generator' => 'php',
    'routeMatcher' => \Knuckles\Scribe\Matching\RouteMatcher::class,
    'strategies' => [
        'metadata' => [
            \Knuckles\Scribe\Extracting\Strategies\Metadata\GetFromDocBlocks::class,
            \Knuckles\Scribe\Extracting\Strategies\Metadata\GetFromMetadataAttributes::class,
        ],
        'urlParameters' => [
            \Knuckles\Scribe\Extracting\Strategies\UrlParameters\GetFromLaravelAPI::class,
        ],
        'queryParameters' => [
            \Knuckles\Scribe\Extracting\Strategies\QueryParameters\GetFromFormRequest::class,
        ],
        'headers' => [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ],
        'bodyParameters' => [
            \Knuckles\Scribe\Extracting\Strategies\BodyParameters\GetFromFormRequest::class,
        ],
        'responses' => [
            \Knuckles\Scribe\Extracting\Strategies\Responses\UseResponseAttributes::class,
            \Knuckles\Scribe\Extracting\Strategies\Responses\ResponseCalls::class,
        ],
        'responseFields' => [
            \Knuckles\Scribe\Extracting\Strategies\ResponseFields\GetFromResponseFieldAttribute::class,
        ],
    ],
    'fractal' => [
        'serializer' => null,
    ],
    'try_it_out' => [
        'enabled' => true,
    ],
    'postman' => [
        'enabled' => true,
        'overrides' => [],
    ],
    'openapi' => [
        'enabled' => true,
        'prefixes' => ['api/'],
    ],
    'groups' => [
        'default' => 'Endpoints',
        'order' => [],
    ],
    'logo' => false,
    'last_updated' => 'Last updated: {date:F j, Y}',
    'example_languages' => ['bash', 'javascript', 'php'],
    'auth' => [
        'enabled' => true,
        'in' => 'bearer',
        'name' => 'Authorization',
        'use_value' => 'Bearer {token}',
        'extra_info' => 'JWT token obtained from `/api/auth/login`',
    ],
];
