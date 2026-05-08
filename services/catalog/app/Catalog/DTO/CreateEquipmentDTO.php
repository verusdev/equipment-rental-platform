<?php

declare(strict_types=1);

namespace App\Catalog\DTO;

final readonly class CreateEquipmentDTO
{
    /**
     * @param array<string, mixed> $specs
     */
    public function __construct(
        public string $categoryId,
        public string $name,
        public string $slug,
        public ?string $description,
        public float $pricePerHour,
        public string $status = 'available',
        public array $specs = [],
    ) {}
}
