<?php

declare(strict_types=1);

namespace App\Catalog\Actions;

use App\Catalog\DTO\EquipmentResponseDTO;
use App\Catalog\DTO\ListEquipmentDTO;
use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final readonly class ListEquipmentAction
{
    private const string CACHE_TAG = 'catalog_equipment';

    private const int CACHE_TTL = 300;

    public function execute(ListEquipmentDTO $dto): array
    {
        $cacheKey = $this->buildCacheKey($dto);

        return Cache::tags([self::CACHE_TAG])
            ->remember($cacheKey, self::CACHE_TTL, fn (): array => $this->query($dto));
    }

    /**
     * @return array{data: Collection<int, EquipmentResponseDTO>, total: int, page: int, per_page: int, last_page: int}
     */
    private function query(ListEquipmentDTO $dto): array
    {
        $query = Equipment::with('category')
            ->when($dto->categoryId, fn ($q) => $q->where('category_id', $dto->categoryId))
            ->when($dto->status, fn ($q) => $q->where('status', $dto->status));

        /** @var LengthAwarePaginator<Equipment> $paginator */
        $paginator = $query->orderBy('name')->paginate($dto->perPage, ['*'], 'page', $dto->page);

        return [
            'data' => $paginator->getCollection()->map(fn (Equipment $e): EquipmentResponseDTO => $this->toResponse($e)),
            'total' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'last_page' => $paginator->lastPage(),
        ];
    }

    private function buildCacheKey(ListEquipmentDTO $dto): string
    {
        $parts = ['equipment:list'];

        if ($dto->categoryId !== null) {
            $parts[] = "cat:{$dto->categoryId}";
        }

        if ($dto->status !== null) {
            $parts[] = "status:{$dto->status}";
        }

        $parts[] = "page:{$dto->page}";
        $parts[] = "per:{$dto->perPage}";

        return implode(':', $parts);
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
