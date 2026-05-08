<?php

declare(strict_types=1);

namespace App\Catalog\DTO;

final readonly class UpdateEquipmentDTO
{
    /**
     * @param array<string, mixed> $specs
     */
    public function __construct(
        public ?string $categoryId = null,
        public ?string $name = null,
        public ?string $slug = null,
        public ?string $description = null,
        public ?float $pricePerHour = null,
        public ?string $status = null,
        public ?array $specs = null,
    ) {}
}
