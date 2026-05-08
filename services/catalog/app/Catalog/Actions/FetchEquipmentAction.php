<?php

declare(strict_types=1);

namespace App\Catalog\Actions;

use App\Catalog\DTO\EquipmentResponseDTO;
use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Support\Facades\Cache;

final readonly class FetchEquipmentAction
{
    private const string CACHE_TAG = 'catalog_equipment';

    private const int CACHE_TTL = 300;

    public function execute(string $slug): EquipmentResponseDTO
    {
        return Cache::tags([self::CACHE_TAG])
            ->remember("equipment:slug:{$slug}", self::CACHE_TTL, function () use ($slug): EquipmentResponseDTO {
                /** @var Equipment|null $equipment */
                $equipment = Equipment::with('category')
                    ->where('slug', $slug)
                    ->first();

                if ($equipment === null) {
                    abort(404, 'Equipment not found');
                }

                return $this->toResponse($equipment);
            });
    }

    public function findById(string $id): EquipmentResponseDTO
    {
        /** @var Equipment|null $equipment */
        $equipment = Equipment::with('category')->find($id);

        if ($equipment === null) {
            abort(404, 'Equipment not found');
        }

        return $this->toResponse($equipment);
    }

    private function toResponse(Equipment $equipment): EquipmentResponseDTO
    {
        /** @var Category $category */
        $category = $equipment->relationLoaded('category') ? $equipment->category : Category::findOrFail($equipment->category_id);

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
