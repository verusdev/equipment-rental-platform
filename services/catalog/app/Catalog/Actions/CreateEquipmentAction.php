<?php

declare(strict_types=1);

namespace App\Catalog\Actions;

use App\Catalog\DTO\CreateEquipmentDTO;
use App\Catalog\DTO\EquipmentResponseDTO;
use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Support\Facades\Cache;

final readonly class CreateEquipmentAction
{
    private const string CACHE_TAG = 'catalog_equipment';

    public function execute(CreateEquipmentDTO $dto): EquipmentResponseDTO
    {
        $category = Category::findOrFail($dto->categoryId);

        $equipment = Equipment::create([
            'category_id' => $dto->categoryId,
            'name' => $dto->name,
            'slug' => $dto->slug,
            'description' => $dto->description,
            'price_per_hour' => $dto->pricePerHour,
            'status' => $dto->status,
            'specs' => $dto->specs,
        ]);

        Cache::tags([self::CACHE_TAG])->flush();

        return $this->toResponse($equipment, $category);
    }

    private function toResponse(Equipment $equipment, Category $category): EquipmentResponseDTO
    {
        return new EquipmentResponseDTO(
            id: $equipment->id,
            categoryId: $equipment->category_id,
            categoryName: $category->name,
            name: $equipment->name,
            slug: $equipment->slug,
            description: $equipment->description,
            pricePerHour: $equipment->price_per_hour,
            status: $equipment->status,
            specs: $equipment->specs ?? [],
            images: $equipment->getMedia('images')->map(fn ($m) => $m->getUrl())->toArray(),
            createdAt: $equipment->created_at->toIso8601String(),
            updatedAt: $equipment->updated_at->toIso8601String(),
        );
    }
}
