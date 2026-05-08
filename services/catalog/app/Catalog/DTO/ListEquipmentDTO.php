<?php

declare(strict_types=1);

namespace App\Catalog\DTO;

final readonly class ListEquipmentDTO
{
    public function __construct(
        public ?string $categoryId = null,
        public ?string $status = null,
        public int $perPage = 15,
        public int $page = 1,
    ) {}
}
