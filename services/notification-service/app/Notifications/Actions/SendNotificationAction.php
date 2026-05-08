<?php

declare(strict_types=1);

namespace App\Notifications\Actions;

use App\Models\Notification;
use App\Notifications\DTO\SendNotificationDTO;
use App\Notifications\Events\NotificationSentEvent;
use Platform\Shared\Events\EventPublisher;

final readonly class SendNotificationAction
{
    public function __construct(
        private EventPublisher $eventPublisher,
    ) {
    }

    public function execute(SendNotificationDTO $dto): Notification
    {
        $notification = Notification::create([
            'user_id' => $dto->userId,
            'type' => $dto->type,
            'channel' => $dto->channel,
            'subject' => $dto->subject,
            'body' => $dto->body,
            'status' => Notification::STATUS_PENDING,
        ]);

        $this->eventPublisher->publish(new NotificationSentEvent($notification));

        return $notification;
    }
}
