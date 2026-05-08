<?php declare(strict_types=1);

namespace App\Orders\DTO;

use Platform\Shared\DTO\AbstractDTO;

readonly class CreateOrderDTO extends AbstractDTO
{
    public function __construct(
        public string $userId,
        public string $equipmentId,
        public string $startDate,
        public string $endDate,
    ) {
    }
}
