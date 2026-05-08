<?php declare(strict_types=1);

namespace App\Orders\DTO;

use Platform\Shared\DTO\AbstractDTO;

readonly class OrderResponseDTO extends AbstractDTO
{
    public function __construct(
        public string $id,
        public string $userId,
        public string $equipmentId,
        public string $startDate,
        public string $endDate,
        public string $totalPrice,
        public string $currency,
        public string $status,
        public string $createdAt,
    ) {
    }
}
