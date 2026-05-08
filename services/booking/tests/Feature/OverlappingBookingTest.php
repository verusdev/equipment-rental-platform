<?php

declare(strict_types=1);

use App\Bookings\DTO\CreateBookingDTO;
use App\Bookings\Enums\BookingStatus;
use App\Catalog\CatalogClient;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->mockCatalogClient(10.00, 'available');
});

it('prevents overlapping bookings on same equipment', function (): void {
    $startsAt = now()->addDay()->toIso8601String();
    $endsAt = now()->addDays(2)->toIso8601String();

    $dto1 = new CreateBookingDTO(
        userId: 'user-1',
        equipmentId: 'eq-1',
        startsAt: $startsAt,
        endsAt: $endsAt,
    );

    $action = app(\App\Bookings\Actions\CreateBookingAction::class);
    $action->execute($dto1);

    $dto2 = new CreateBookingDTO(
        userId: 'user-2',
        equipmentId: 'eq-1',
        startsAt: now()->addDay()->addHours(12)->toIso8601String(),
        endsAt: now()->addDays(3)->toIso8601String(),
    );

    expect(fn () => $action->execute($dto2))->toThrow(\Illuminate\Database\QueryException::class);
});

it('allows booking on different equipment for same time', function (): void {
    $startsAt = now()->addDay()->toIso8601String();
    $endsAt = now()->addDays(2)->toIso8601String();

    $dto1 = new CreateBookingDTO(
        userId: 'user-1',
        equipmentId: 'eq-1',
        startsAt: $startsAt,
        endsAt: $endsAt,
    );

    $dto2 = new CreateBookingDTO(
        userId: 'user-1',
        equipmentId: 'eq-2',
        startsAt: $startsAt,
        endsAt: $endsAt,
    );

    $action = app(\App\Bookings\Actions\CreateBookingAction::class);
    $action->execute($dto1);

    $result = $action->execute($dto2);

    expect($result->status)->toBe(BookingStatus::PendingPayment);
});

it('allows booking after previous booking ends', function (): void {
    $dto1 = new CreateBookingDTO(
        userId: 'user-1',
        equipmentId: 'eq-1',
        startsAt: now()->addDay()->toIso8601String(),
        endsAt: now()->addDays(2)->toIso8601String(),
    );

    $dto2 = new CreateBookingDTO(
        userId: 'user-2',
        equipmentId: 'eq-1',
        startsAt: now()->addDays(2)->addHour()->toIso8601String(),
        endsAt: now()->addDays(3)->toIso8601String(),
    );

    $action = app(\App\Bookings\Actions\CreateBookingAction::class);
    $action->execute($dto1);

    $result = $action->execute($dto2);

    expect($result->status)->toBe(BookingStatus::PendingPayment);
});

it('throws exception with SQLSTATE 23P01 on overlap', function (): void {
    $dto1 = new CreateBookingDTO(
        userId: 'user-1',
        equipmentId: 'eq-1',
        startsAt: now()->addDay()->toIso8601String(),
        endsAt: now()->addDays(2)->toIso8601String(),
    );

    $action = app(\App\Bookings\Actions\CreateBookingAction::class);
    $action->execute($dto1);

    $dto2 = new CreateBookingDTO(
        userId: 'user-2',
        equipmentId: 'eq-1',
        startsAt: now()->addDay()->addHours(6)->toIso8601String(),
        endsAt: now()->addDays(2)->addHours(6)->toIso8601String(),
    );

    try {
        $action->execute($dto2);
        expect(true)->toBeFalse('Should have thrown an exception');
    } catch (\Illuminate\Database\QueryException $e) {
        expect($e->getCode())->toBe('23P01');
    }
});
