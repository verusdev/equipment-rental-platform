<?php

declare(strict_types=1);

namespace App\Payments\DTO;

use Platform\Shared\DTO\AbstractDTO;

class PaymentResponseDTO extends AbstractDTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $orderId,
        public readonly float $amount,
        public readonly string $currency,
        public readonly string $status,
        public readonly string $provider,
        public readonly ?string $providerReference,
        public readonly ?string $paidAt,
        public readonly string $createdAt,
    ) {
    }
}
