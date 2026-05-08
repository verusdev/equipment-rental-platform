<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Billing\Listeners\ProcessBookingCreated;
use Illuminate\Console\Command;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class ConsumeBookingEvents extends Command
{
    protected $signature = 'rabbitmq:consume-booking-events';

    protected $description = 'Consume booking events from RabbitMQ';

    private AMQPStreamConnection $connection;

    private AMQPChannel $channel;

    public function handle(ProcessBookingCreated $handler): int
    {
        $this->connection = new AMQPStreamConnection(
            host: config('queue.connections.rabbitmq.hosts.0.host', 'rabbitmq'),
            port: config('queue.connections.rabbitmq.hosts.0.port', 5672),
            user: config('queue.connections.rabbitmq.hosts.0.user', 'platform'),
            password: config('queue.connections.rabbitmq.hosts.0.password', 'platform_secret'),
        );

        $this->channel = $this->connection->channel();

        $this->channel->queue_declare(
            queue: 'billing.booking.created',
            passive: false,
            durable: true,
            exclusive: false,
            auto_delete: false,
        );

        $this->channel->queue_declare(
            queue: 'billing.booking.created.dlx',
            passive: false,
            durable: true,
            exclusive: false,
            auto_delete: false,
        );

        $this->channel->exchange_declare(
            exchange: 'platform_events',
            type: 'topic',
            passive: false,
            durable: true,
            auto_delete: false,
        );

        $this->channel->exchange_declare(
            exchange: 'dlx_exchange',
            type: 'direct',
            passive: false,
            durable: true,
            auto_delete: false,
        );

        $this->channel->queue_bind(
            queue: 'billing.booking.created.dlx',
            exchange: 'dlx_exchange',
            routing_key: 'billing.booking.created.dl',
        );

        $this->channel->queue_bind(
            queue: 'billing.booking.created',
            exchange: 'platform_events',
            routing_key: 'booking.created',
        );

        $this->info('Listening for booking events...');

        $callback = function (AMQPMessage $message) use ($handler): void {
            $data = json_decode($message->body, true, 512, JSON_THROW_ON_ERROR);

            $event = new \App\Billing\Events\BookingCreated(
                bookingId: $data['payload']['booking_id'] ?? $data['aggregate_id'],
                userId: $data['payload']['user_id'] ?? '',
                equipmentId: $data['payload']['equipment_id'] ?? '',
                totalPrice: $data['payload']['total_price'] ?? '0',
                deposit: $data['payload']['deposit'] ?? '0',
                startsAt: $data['payload']['starts_at'] ?? now()->toIso8601String(),
                endsAt: $data['payload']['ends_at'] ?? now()->toIso8601String(),
            );

            try {
                $handler->handle($event);
                $message->ack();
            } catch (\Throwable $e) {
                $attempts = (int) ($message->get('x-death')[0]['count'] ?? 0);

                if ($attempts >= 3) {
                    $this->error("Message moved to DLQ after {$attempts} attempts: {$e->getMessage()}");
                    $message->nack(false, false);
                } else {
                    $delay = (int) pow(2, $attempts) * 10;
                    $this->warn("Attempt {$attempts} failed, retrying in {$delay}s: {$e->getMessage()}");
                    $message->nack(true, false);
                }
            }
        };

        $this->channel->basic_qos(prefetch_count: 1);

        $this->channel->basic_consume(
            queue: 'billing.booking.created',
            consumer_tag: 'billing_booking_created',
            no_ack: false,
            callback: $callback,
        );

        while ($this->channel->is_consuming()) {
            $this->channel->wait();
        }

        return Command::SUCCESS;
    }

    public function __destruct()
    {
        $this->channel?->close();
        $this->connection?->close();
    }
}
