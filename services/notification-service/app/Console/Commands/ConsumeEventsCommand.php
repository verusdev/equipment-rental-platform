<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Notifications\Handlers\OrderCreatedHandler;
use App\Notifications\Handlers\PaymentProcessedHandler;
use Illuminate\Console\Command;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

class ConsumeEventsCommand extends Command
{
    protected $signature = 'rabbitmq:consume {--timeout=300}';

    protected $description = 'Consume events from RabbitMQ platform_events exchange';

    private AMQPStreamConnection $connection;

    private AMQPChannel $channel;

    public function handle(): int
    {
        $this->connection = new AMQPStreamConnection(
            config('rabbitmq.host'),
            (int) config('rabbitmq.port'),
            config('rabbitmq.user'),
            config('rabbitmq.password'),
            config('rabbitmq.vhost'),
        );

        $this->channel = $this->connection->channel();

        $this->channel->basic_qos(null, config('rabbitmq.prefetch_count', 10), null);

        $this->declareExchange();

        $queue = config('rabbitmq.queue', 'notification_service');

        $this->channel->queue_declare(
            queue: $queue,
            passive: false,
            durable: true,
            exclusive: false,
            auto_delete: false,
        );

        $this->bindEventRoutingKeys($queue);

        $this->info("Listening for messages on queue: {$queue}");

        $timeout = (int) $this->option('timeout');

        $this->channel->basic_consume(
            queue: $queue,
            consumer_tag: 'notification-service-consumer',
            no_ack: false,
            callback: fn (AMQPMessage $message) => $this->processMessage($message),
        );

        $startTime = time();

        while ($this->channel->is_consuming()) {
            if (time() - $startTime > $timeout) {
                $this->info('Timeout reached, shutting down consumer.');
                break;
            }

            try {
                $this->channel->wait(null, false, 1);
            } catch (\Exception $e) {
                $this->error("Consumer error: {$e->getMessage()}");
                $this->channel->close();
                $this->connection->close();
                return Command::FAILURE;
            }
        }

        $this->channel->close();
        $this->connection->close();

        return Command::SUCCESS;
    }

    private function declareExchange(): void
    {
        $exchange = config('rabbitmq.exchange', 'platform_events');

        $this->channel->exchange_declare(
            exchange: $exchange,
            type: 'topic',
            passive: false,
            durable: true,
            auto_delete: false,
        );
    }

    private function bindEventRoutingKeys(string $queue): void
    {
        $exchange = config('rabbitmq.exchange', 'platform_events');

        $eventMappings = [
            'order.created' => OrderCreatedHandler::class,
            'payment.processed' => PaymentProcessedHandler::class,
        ];

        foreach ($eventMappings as $routingKey => $handler) {
            $this->channel->queue_bind(
                queue: $queue,
                exchange: $exchange,
                routing_key: $routingKey,
            );

            $this->info("Bound routing key '{$routingKey}' to queue '{$queue}'");
        }
    }

    private function processMessage(AMQPMessage $message): void
    {
        try {
            $body = json_decode($message->body, true);

            if (!is_array($body)) {
                $this->warn('Invalid message body, rejecting.');
                $message->ack();
                return;
            }

            $routingKey = $message->getRoutingKey();

            $handlers = [
                'order.created' => fn () => app(OrderCreatedHandler::class)->handle($body),
                'payment.processed' => fn () => app(PaymentProcessedHandler::class)->handle($body),
            ];

            if (isset($handlers[$routingKey])) {
                $handlers[$routingKey]();
                $this->info("Processed event: {$routingKey}");
                $message->ack();
            } else {
                $this->warn("No handler for routing key: {$routingKey}");
                $message->ack();
            }
        } catch (\Throwable $e) {
            $this->error("Failed to process message: {$e->getMessage()}");
            $message->nack(false, true);
        }
    }
}
