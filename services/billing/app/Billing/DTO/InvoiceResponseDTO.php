<?php

declare(strict_types=1);

namespace App\Billing\DTO;

final readonly class InvoiceResponseDTO
{
    public function __construct(
        public string $id,
        public string $bookingId,
        public string $userId,
        public string $amount,
        public string $deposit,
        public string $total,
        public string $currency,
        public string $status,
        public ?string $paidAt,
        public string $createdAt,
    ) {}

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'booking_id' => $this->bookingId,
            'user_id' => $this->userId,
            'amount' => $this->amount,
            'deposit' => $this->deposit,
            'total' => $this->total,
            'currency' => $this->currency,
            'status' => $this->status,
            'paid_at' => $this->paidAt,
            'created_at' => $this->createdAt,
        ];
    }
}
