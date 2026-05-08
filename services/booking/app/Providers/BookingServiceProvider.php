<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Platform\Shared\Events\EventPublisher;
use Platform\Shared\Events\RabbitMQEventPublisher;
use Platform\Shared\Idempotency\IdempotencyGuard;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

class BookingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(EventPublisher::class, static function ($app): EventPublisher {
            return new RabbitMQEventPublisher(
                host: config('queue.connections.rabbitmq.hosts.0.host', 'rabbitmq'),
                port: (int) config('queue.connections.rabbitmq.hosts.0.port', 5672),
                user: config('queue.connections.rabbitmq.hosts.0.user', 'platform'),
                password: config('queue.connections.rabbitmq.hosts.0.password', 'platform_secret'),
                exchange: 'platform_events',
            );
        });

        $this->app->singleton(IdempotencyGuard::class, static function ($app): IdempotencyGuard {
            return new IdempotencyGuard($app->make(CacheRepository::class));
        });
    }

    public function boot(): void {}
}
