<?php

declare(strict_types=1);

namespace App\Notifications\Actions;

use App\Models\Notification;
use Illuminate\Database\Eloquent\Collection;

final readonly class GetNotificationsAction
{
    public function execute(string $userId): Collection
    {
        return Notification::where('user_id', $userId)
            ->orderByDesc('created_at')
            ->get();
    }
}
