<?php

declare(strict_types=1);

namespace App\Catalog\Actions;

use App\Catalog\DTO\EquipmentResponseDTO;
use App\Catalog\DTO\UpdateEquipmentDTO;
use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Support\Facades\Cache;

final readonly class UpdateEquipmentAction
{
    private const string CACHE_TAG = 'catalog_equipment';

    public function execute(Equipment $equipment, UpdateEquipmentDTO $dto): EquipmentResponseDTO
    {
        $updates = array_filter([
            'category_id' => $dto->categoryId,
            'name' => $dto->name,
            'slug' => $dto->slug,
            'description' => $dto->description,
            'price_per_hour' => $dto->pricePerHour,
            'status' => $dto->status,
            'specs' => $dto->specs,
        ], fn ($v): bool => $v !== null);

        $equipment->update($updates);

        $equipment->refresh();
        $equipment->load('category');

        Cache::tags([self::CACHE_TAG])->flush();

        /** @var Category $category */
        $category = $equipment->category;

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
