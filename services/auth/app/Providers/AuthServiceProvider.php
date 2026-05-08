<?php

declare(strict_types=1);

namespace App\Providers;

use App\Jwt\JwtProvider;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(JwtProvider::class, static function ($app): JwtProvider {
            return new JwtProvider(
                secret: config('auth.jwt_secret'),
                issuer: config('auth.jwt_issuer', 'auth-service'),
            );
        });
    }

    public function boot(): void {}
}
