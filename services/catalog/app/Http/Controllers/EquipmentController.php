<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Catalog\Actions\CreateEquipmentAction;
use App\Catalog\Actions\DeleteEquipmentAction;
use App\Catalog\Actions\FetchEquipmentAction;
use App\Catalog\Actions\GetBusySlotsAction;
use App\Catalog\Actions\ListEquipmentAction;
use App\Catalog\Actions\UpdateEquipmentAction;
use App\Catalog\DTO\CreateEquipmentDTO;
use App\Catalog\DTO\ListEquipmentDTO;
use App\Catalog\DTO\UpdateEquipmentDTO;
use App\Models\Equipment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class EquipmentController extends Controller
{
    public function index(Request $request, ListEquipmentAction $action): JsonResponse
    {
        $dto = new ListEquipmentDTO(
            categoryId: $request->query('category_id'),
            status: $request->query('status'),
            perPage: (int) $request->query('per_page', 15),
            page: (int) $request->query('page', 1),
        );

        $result = $action->execute($dto);

        return response()->json($result);
    }

    public function show(string $slug, FetchEquipmentAction $action): JsonResponse
    {
        $result = $action->execute($slug);

        return response()->json($result->toArray());
    }

    public function store(Request $request, CreateEquipmentAction $action): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'uuid', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:equipment,slug'],
            'description' => ['nullable', 'string'],
            'price_per_hour' => ['required', 'numeric', 'min:0'],
            'status' => ['sometimes', 'in:available,maintenance'],
            'specs' => ['nullable', 'array'],
        ]);

        $dto = new CreateEquipmentDTO(
            categoryId: $validated['category_id'],
            name: $validated['name'],
            slug: $validated['slug'],
            description: $validated['description'] ?? null,
            pricePerHour: (float) $validated['price_per_hour'],
            status: $validated['status'] ?? 'available',
            specs: $validated['specs'] ?? [],
        );

        $result = $action->execute($dto);

        return response()->json($result->toArray(), 201);
    }

    public function update(Request $request, string $id, UpdateEquipmentAction $action): JsonResponse
    {
        $equipment = Equipment::findOrFail($id);

        $validated = $request->validate([
            'category_id' => ['sometimes', 'uuid', 'exists:categories,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255', 'unique:equipment,slug,' . $id],
            'description' => ['nullable', 'string'],
            'price_per_hour' => ['sometimes', 'numeric', 'min:0'],
            'status' => ['sometimes', 'in:available,maintenance'],
            'specs' => ['nullable', 'array'],
        ]);

        $dto = new UpdateEquipmentDTO(
            categoryId: $validated['category_id'] ?? null,
            name: $validated['name'] ?? null,
            slug: $validated['slug'] ?? null,
            description: $validated['description'] ?? null,
            pricePerHour: isset($validated['price_per_hour']) ? (float) $validated['price_per_hour'] : null,
            status: $validated['status'] ?? null,
            specs: $validated['specs'] ?? null,
        );

        $result = $action->execute($equipment, $dto);

        return response()->json($result->toArray());
    }

    public function destroy(string $id, DeleteEquipmentAction $action): JsonResponse
    {
        $equipment = Equipment::findOrFail($id);

        $action->execute($equipment);

        return response()->json(['message' => 'Equipment deleted']);
    }

    public function busySlots(string $id, GetBusySlotsAction $action): JsonResponse
    {
        $slots = $action->execute($id);

        return response()->json(['slots' => $slots]);
    }
}
