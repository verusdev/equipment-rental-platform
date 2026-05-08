<?php

declare(strict_types=1);

namespace App\Billing\DTO;

final readonly class CreateInvoiceDTO
{
    public function __construct(
        public string $bookingId,
        public string $userId,
        public string $amount,
        public string $deposit,
        public string $currency = 'USD',
    ) {}
}
