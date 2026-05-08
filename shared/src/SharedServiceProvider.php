<?php

declare(strict_types=1);

namespace Platform\Shared;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\ServiceProvider;
use Platform\Shared\Events\EventPublisher;
use Platform\Shared\Events\RabbitMQEventPublisher;
use Platform\Shared\Idempotency\IdempotencyGuard;

class SharedServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(EventPublisher::class, static function ($app): EventPublisher {
            return new RabbitMQEventPublisher(
                host: config('rabbitmq.host', 'rabbitmq'),
                port: (int) config('rabbitmq.port', 5672),
                user: config('rabbitmq.user', 'platform'),
                password: config('rabbitmq.password', ''),
                exchange: config('rabbitmq.exchange', 'platform_events'),
            );
        });

        $this->app->singleton(IdempotencyGuard::class, static function ($app): IdempotencyGuard {
            return new IdempotencyGuard($app->make(CacheRepository::class));
        });
    }

    public function boot(): void {}
}
