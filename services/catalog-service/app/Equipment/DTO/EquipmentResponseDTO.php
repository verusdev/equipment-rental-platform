<?php

declare(strict_types=1);

namespace App\Equipment\DTO;

use Platform\Shared\DTO\AbstractDTO;

final readonly class EquipmentResponseDTO extends AbstractDTO
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $description,
        public string $categoryId,
        public float $pricePerDay,
        public string $currency,
        public string $status,
        public string $createdAt,
    ) {}
}
