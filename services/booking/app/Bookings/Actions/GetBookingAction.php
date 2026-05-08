<?php

declare(strict_types=1);

namespace App\Bookings\Actions;

use App\Bookings\DTO\BookingResponseDTO;
use App\Models\Booking;

final readonly class GetBookingAction
{
    public function execute(string $id): BookingResponseDTO
    {
        $booking = Booking::findOrFail($id);

        return $this->toResponse($booking);
    }

    public function executeByUser(string $userId): array
    {
        $bookings = Booking::where('user_id', $userId)
            ->orderByDesc('created_at')
            ->get();

        return $bookings->map(fn (Booking $b): BookingResponseDTO => $this->toResponse($b))->toArray();
    }

    private function toResponse(Booking $booking): BookingResponseDTO
    {
        return new BookingResponseDTO(
            id: $booking->id,
            userId: $booking->user_id,
            equipmentId: $booking->equipment_id,
            startsAt: $booking->starts_at->toIso8601String(),
            endsAt: $booking->ends_at->toIso8601String(),
            totalPrice: $booking->total_price,
            deposit: $booking->deposit,
            status: $booking->status,
            version: $booking->version,
            createdAt: $booking->created_at->toIso8601String(),
        );
    }
}
