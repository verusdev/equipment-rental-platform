<?php

declare(strict_types=1);

return [
    'jwt_secret' => env('JWT_SECRET', ''),
    'jwt_issuer' => env('JWT_ISSUER', 'auth-service'),
];
