<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Models\Notification;
use Platform\Shared\Events\DomainEvent;

final readonly class NotificationSentEvent implements DomainEvent
{
    public function __construct(
        public Notification $notification,
    ) {
    }

    public function eventName(): string
    {
        return 'notification.sent';
    }

    public function payload(): array
    {
        return [
            'id' => $this->notification->id,
            'user_id' => $this->notification->user_id,
            'type' => $this->notification->type,
            'channel' => $this->notification->channel,
            'subject' => $this->notification->subject,
            'body' => $this->notification->body,
            'status' => $this->notification->status,
            'sent_at' => $this->notification->sent_at?->toIso8601String(),
        ];
    }
}
