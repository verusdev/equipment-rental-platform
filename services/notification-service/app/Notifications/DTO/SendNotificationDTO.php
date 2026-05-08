<?php

declare(strict_types=1);

namespace App\Notifications\DTO;

use Platform\Shared\DTO\AbstractDTO;

final class SendNotificationDTO extends AbstractDTO
{
    public function __construct(
        public readonly string $userId,
        public readonly string $type,
        public readonly string $channel,
        public readonly string $subject,
        public readonly string $body,
    ) {
    }
}
