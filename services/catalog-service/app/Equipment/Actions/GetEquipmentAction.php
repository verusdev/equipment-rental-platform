<?php

declare(strict_types=1);

namespace App\Equipment\Actions;

use App\Equipment\DTO\EquipmentResponseDTO;
use App\Models\Equipment;

final readonly class GetEquipmentAction
{
    public function execute(string $equipmentId): EquipmentResponseDTO
    {
        /** @var Equipment|null $equipment */
        $equipment = Equipment::find($equipmentId);

        if ($equipment === null) {
            abort(404, 'Equipment not found');
        }

        return $this->toResponse($equipment);
    }

    private function toResponse(Equipment $equipment): EquipmentResponseDTO
    {
        return new EquipmentResponseDTO(
            id: (string) $equipment->id,
            name: $equipment->name,
            description: $equipment->description,
            categoryId: $equipment->category_id,
            pricePerDay: (float) $equipment->price_per_day,
            currency: $equipment->currency,
            status: $equipment->status,
            createdAt: $equipment->created_at->toIso8601String(),
        );
    }
}
