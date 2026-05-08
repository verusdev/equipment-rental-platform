<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bookings\Actions\CreateBookingAction;
use App\Bookings\Actions\GetBookingAction;
use App\Bookings\DTO\CreateBookingDTO;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class BookingController extends Controller
{
    public function index(Request $request, GetBookingAction $action): JsonResponse
    {
        $userId = $request->attributes->get('auth_user_id');

        $results = $action->executeByUser($userId);

        return response()->json(['data' => $results]);
    }

    public function show(string $id, GetBookingAction $action): JsonResponse
    {
        $result = $action->execute($id);

        return response()->json($result->toArray());
    }

    public function store(Request $request, CreateBookingAction $action): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'uuid'],
            'equipment_id' => ['required', 'uuid'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $dto = new CreateBookingDTO(
            userId: $validated['user_id'],
            equipmentId: $validated['equipment_id'],
            startsAt: $validated['starts_at'],
            endsAt: $validated['ends_at'],
        );

        $result = $action->execute($dto);

        return response()->json($result->toArray(), 201);
    }
}
