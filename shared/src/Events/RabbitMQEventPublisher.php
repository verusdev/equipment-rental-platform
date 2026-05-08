<?php

declare(strict_types=1);

namespace Platform\Shared\Events;

use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

readonly class RabbitMQEventPublisher implements EventPublisher
{
    private AMQPStreamConnection $connection;

    private AMQPChannel $channel;

    public function __construct(
        private string $host,
        private int $port,
        private string $user,
        private string $password,
        private string $exchange = 'platform_events',
    ) {
        $this->connection = new AMQPStreamConnection(
            $this->host,
            $this->port,
            $this->user,
            $this->password,
        );

        $this->channel = $this->connection->channel();

        $this->channel->exchange_declare(
            $this->exchange,
            'topic',
            false,
            true,
            false,
        );
    }

    public function publish(DomainEvent $event): void
    {
        $body = json_encode([
            'event_name' => $event->eventName(),
            'aggregate_id' => $event->aggregateId(),
            'occurred_at' => $event->occurredAt()->format(DATE_ATOM),
            'payload' => $event->payload(),
        ], JSON_THROW_ON_ERROR);

        $message = new AMQPMessage(
            $body,
            [
                'content_type' => 'application/json',
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                'message_id' => (string) str()->uuid(),
                'timestamp' => time(),
            ],
        );

        $this->channel->basic_publish(
            $message,
            $this->exchange,
            $event->eventName(),
        );
    }

    /**
     * @param DomainEvent[] $events
     */
    public function publishBatch(array $events): void
    {
        foreach ($events as $event) {
            $this->publish($event);
        }
    }

    public function __destruct()
    {
        $this->channel?->close();
        $this->connection?->close();
    }
}
