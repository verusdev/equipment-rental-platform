<?php

declare(strict_types=1);

namespace App\Payments\DTO;

use Platform\Shared\DTO\AbstractDTO;

class CreatePaymentDTO extends AbstractDTO
{
    public function __construct(
        public readonly string $orderId,
        public readonly float $amount,
        public readonly string $currency,
        public readonly string $provider,
    ) {
    }
}
