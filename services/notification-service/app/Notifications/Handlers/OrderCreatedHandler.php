<?php

declare(strict_types=1);

namespace App\Notifications\Handlers;

use App\Notifications\Actions\SendNotificationAction;
use App\Notifications\DTO\SendNotificationDTO;
use Platform\Shared\Events\EventHandler;

final readonly class OrderCreatedHandler implements EventHandler
{
    public function __construct(
        private SendNotificationAction $sendNotificationAction,
    ) {
    }

    public function handles(): string
    {
        return 'order.created';
    }

    public function handle(array $payload): void
    {
        $dto = new SendNotificationDTO(
            userId: $payload['user_id'] ?? '',
            type: 'order_created',
            channel: $payload['channel'] ?? 'email',
            subject: $payload['subject'] ?? 'Your order has been created',
            body: $payload['body'] ?? '',
        );

        $this->sendNotificationAction->execute($dto);
    }
}
