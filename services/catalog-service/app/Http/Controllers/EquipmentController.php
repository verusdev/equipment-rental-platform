<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Equipment\Actions\CreateEquipmentAction;
use App\Equipment\Actions\GetEquipmentAction;
use App\Equipment\DTO\CreateEquipmentDTO;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class EquipmentController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([]);
    }

    public function show(string $id, GetEquipmentAction $action): JsonResponse
    {
        $result = $action->execute($id);

        return response()->json($result->toArray());
    }

    public function store(Request $request, CreateEquipmentAction $action): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category_id' => ['required', 'string', 'exists:categories,id'],
            'price_per_day' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'status' => ['required', 'string', 'in:draft,active,inactive'],
        ]);

        $dto = new CreateEquipmentDTO(
            name: $validated['name'],
            description: $validated['description'] ?? null,
            categoryId: $validated['category_id'],
            pricePerDay: (float) $validated['price_per_day'],
            currency: $validated['currency'],
            status: $validated['status'],
        );

        $result = $action->execute($dto);

        return response()->json($result->toArray(), 201);
    }
}
