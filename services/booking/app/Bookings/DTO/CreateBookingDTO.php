<?php

declare(strict_types=1);

namespace App\Bookings\DTO;

final readonly class CreateBookingDTO
{
    public function __construct(
        public string $userId,
        public string $equipmentId,
        public string $startsAt,
        public string $endsAt,
    ) {}
}
