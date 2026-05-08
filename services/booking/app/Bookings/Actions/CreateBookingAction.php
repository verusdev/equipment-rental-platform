<?php

declare(strict_types=1);

namespace App\Bookings\Actions;

use App\Bookings\DTO\BookingResponseDTO;
use App\Bookings\DTO\CreateBookingDTO;
use App\Bookings\Enums\BookingStatus;
use App\Bookings\Events\BookingCreated;
use App\Bookings\Jobs\ProcessBookingExpiration;
use App\Catalog\CatalogClient;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class CreateBookingAction
{
    public function __construct(
        private CatalogClient $catalogClient,
    ) {}

    public function execute(CreateBookingDTO $dto): BookingResponseDTO
    {
        $equipment = $this->catalogClient->getEquipment($dto->equipmentId);

        if ($equipment->status !== 'available') {
            abort(409, 'Equipment is not available');
        }

        $startsAt = CarbonImmutable::parse($dto->startsAt);
        $endsAt = CarbonImmutable::parse($dto->endsAt);

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            abort(422, 'End time must be after start time');
        }

        $hours = $startsAt->diffInHours($endsAt);

        $totalPrice = $equipment->pricePerHour * $hours;
        $deposit = $totalPrice * 0.1;

        $booking = DB::transaction(function () use ($dto, $startsAt, $endsAt, $totalPrice, $deposit): Booking {
            $booking = Booking::create([
                'user_id' => $dto->userId,
                'equipment_id' => $dto->equipmentId,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'total_price' => $totalPrice,
                'deposit' => $deposit,
                'status' => BookingStatus::PendingPayment,
            ]);

            return $booking;
        });

        BookingCreated::dispatch($booking);

        ProcessBookingExpiration::dispatch($booking->id)->delay(now()->addMinutes(15));

        return $this->toResponse($booking);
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
