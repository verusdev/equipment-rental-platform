<?php

declare(strict_types=1);

namespace App\Equipment\Actions;

use App\Equipment\DTO\CreateEquipmentDTO;
use App\Equipment\DTO\EquipmentResponseDTO;
use App\Equipment\Events\EquipmentCreatedEvent;
use App\Models\Equipment;
use Illuminate\Support\Str;
use Platform\Shared\Events\EventPublisher;

final readonly class CreateEquipmentAction
{
    public function __construct(
        private EventPublisher $eventPublisher,
    ) {}

    public function execute(CreateEquipmentDTO $dto): EquipmentResponseDTO
    {
        $equipment = Equipment::create([
            'id' => Str::uuid(),
            'name' => $dto->name,
            'description' => $dto->description,
            'category_id' => $dto->categoryId,
            'price_per_day' => $dto->pricePerDay,
            'currency' => $dto->currency,
            'status' => $dto->status,
        ]);

        $this->eventPublisher->publish(
            new EquipmentCreatedEvent(
                aggregateId: (string) $equipment->id,
                name: $equipment->name,
                categoryId: $equipment->category_id,
                pricePerDay: $equipment->price_per_day,
            ),
        );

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
