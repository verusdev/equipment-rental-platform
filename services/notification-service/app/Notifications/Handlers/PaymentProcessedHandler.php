<?php

declare(strict_types=1);

namespace App\Notifications\Handlers;

use App\Notifications\Actions\SendNotificationAction;
use App\Notifications\DTO\SendNotificationDTO;
use Platform\Shared\Events\EventHandler;

final readonly class PaymentProcessedHandler implements EventHandler
{
    public function __construct(
        private SendNotificationAction $sendNotificationAction,
    ) {
    }

    public function handles(): string
    {
        return 'payment.processed';
    }

    public function handle(array $payload): void
    {
        $dto = new SendNotificationDTO(
            userId: $payload['user_id'] ?? '',
            type: 'payment_processed',
            channel: $payload['channel'] ?? 'email',
            subject: $payload['subject'] ?? 'Your payment has been processed',
            body: $payload['body'] ?? '',
        );

        $this->sendNotificationAction->execute($dto);
    }
}
