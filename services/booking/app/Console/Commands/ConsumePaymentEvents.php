<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bookings\Listeners\ProcessPaymentConfirmed;
use App\Bookings\Listeners\ProcessPaymentFailed;
use Illuminate\Console\Command;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class ConsumePaymentEvents extends Command
{
    protected $signature = 'rabbitmq:consume-payment-events';

    protected $description = 'Consume payment events from RabbitMQ';

    private AMQPStreamConnection $connection;

    private AMQPChannel $channel;

    public function handle(ProcessPaymentConfirmed $confirmedHandler, ProcessPaymentFailed $failedHandler): int
    {
        $this->connection = new AMQPStreamConnection(
            host: config('queue.connections.rabbitmq.hosts.0.host', 'rabbitmq'),
            port: config('queue.connections.rabbitmq.hosts.0.port', 5672),
            user: config('queue.connections.rabbitmq.hosts.0.user', 'platform'),
            password: config('queue.connections.rabbitmq.hosts.0.password', 'platform_secret'),
        );

        $this->channel = $this->connection->channel();

        $this->channel->queue_declare(
            queue: 'booking.payment.confirmed',
            passive: false,
            durable: true,
            exclusive: false,
            auto_delete: false,
        );

        $this->channel->queue_declare(
            queue: 'booking.payment.failed',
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

        $this->channel->queue_bind(
            queue: 'booking.payment.confirmed',
            exchange: 'platform_events',
            routing_key: 'payment.confirmed',
        );

        $this->channel->queue_bind(
            queue: 'booking.payment.failed',
            exchange: 'platform_events',
            routing_key: 'payment.failed',
        );

        $this->info('Listening for payment events...');

        $callback = function (AMQPMessage $message) use ($confirmedHandler, $failedHandler): void {
            $data = json_decode($message->body, true, 512, JSON_THROW_ON_ERROR);

            $eventName = $message->getRoutingKey();

            match ($eventName) {
                'payment.confirmed' => $confirmedHandler->handle($data['payload']),
                'payment.failed' => $failedHandler->handle($data['payload']),
                default => $this->warn("Unknown event: {$eventName}"),
            };

            $message->ack();
        };

        $this->channel->basic_qos(prefetch_count: 1);

        $this->channel->basic_consume(
            queue: 'booking.payment.confirmed',
            consumer_tag: 'booking_payment_confirmed',
            no_ack: false,
            callback: $callback,
        );

        $this->channel->basic_consume(
            queue: 'booking.payment.failed',
            consumer_tag: 'booking_payment_failed',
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
