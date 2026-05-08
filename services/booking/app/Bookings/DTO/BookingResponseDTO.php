<?php

declare(strict_types=1);

namespace App\Bookings\DTO;

use App\Bookings\Enums\BookingStatus;

final readonly class BookingResponseDTO
{
    public function __construct(
        public string $id,
        public string $userId,
        public string $equipmentId,
        public string $startsAt,
        public string $endsAt,
        public string $totalPrice,
        public string $deposit,
        public BookingStatus $status,
        public int $version,
        public string $createdAt,
    ) {}

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'equipment_id' => $this->equipmentId,
            'starts_at' => $this->startsAt,
            'ends_at' => $this->endsAt,
            'total_price' => $this->totalPrice,
            'deposit' => $this->deposit,
            'status' => $this->status->value,
            'version' => $this->version,
            'created_at' => $this->createdAt,
        ];
    }
}
