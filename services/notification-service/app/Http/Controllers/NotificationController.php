<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Notifications\Actions\GetNotificationsAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        private readonly GetNotificationsAction $getNotificationsAction,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $notifications = $this->getNotificationsAction->execute($userId);

        return response()->json($notifications);
    }
}
