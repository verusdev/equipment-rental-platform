<?php

declare(strict_types=1);

namespace App\Catalog\DTO;

final readonly class EquipmentResponseDTO
{
    /**
     * @param array<string, mixed> $specs
     * @param string[] $images
     */
    public function __construct(
        public string $id,
        public string $categoryId,
        public string $categoryName,
        public string $name,
        public string $slug,
        public ?string $description,
        public string $pricePerHour,
        public string $status,
        public array $specs,
        public array $images,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->categoryId,
            'category_name' => $this->categoryName,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price_per_hour' => $this->pricePerHour,
            'status' => $this->status,
            'specs' => $this->specs,
            'images' => $this->images,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
