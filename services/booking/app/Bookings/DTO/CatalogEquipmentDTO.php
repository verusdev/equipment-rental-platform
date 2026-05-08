<?php

declare(strict_types=1);

namespace App\Bookings\DTO;

final readonly class CatalogEquipmentDTO
{
    public function __construct(
        public string $id,
        public float $pricePerHour,
        public string $status,
    ) {}
}
