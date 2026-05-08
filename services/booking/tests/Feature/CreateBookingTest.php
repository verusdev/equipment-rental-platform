<?php

declare(strict_types=1);

use App\Bookings\Actions\CreateBookingAction;
use App\Bookings\DTO\CreateBookingDTO;
use App\Bookings\Enums\BookingStatus;
use App\Bookings\Events\BookingCreated;
use App\Catalog\CatalogClient;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->mockCatalogClient(10.00, 'available');
});

it('creates a booking with pending_payment status', function (): void {
    Event::fake([BookingCreated::class]);

    $dto = new CreateBookingDTO(
        userId: 'user-123',
        equipmentId: 'eq-456',
        startsAt: now()->addDay()->toIso8601String(),
        endsAt: now()->addDays(2)->toIso8601String(),
    );

    $action = app(CreateBookingAction::class);
    $result = $action->execute($dto);

    expect($result->status)->toBe(BookingStatus::PendingPayment)
        ->and($result->userId)->toBe('user-123')
        ->and($result->equipmentId)->toBe('eq-456')
        ->and($result->totalPrice)->toBe('240.00')
        ->and($result->deposit)->toBe('24.00')
        ->and($result->version)->toBe(1);

    Event::assertDispatched(BookingCreated::class);
    $this->assertDatabaseHas('bookings', ['user_id' => 'user-123', 'status' => 'pending_payment']);
});

it('calculates price based on hours', function (): void {
    $this->mockCatalogClient(25.50, 'available');

    $dto = new CreateBookingDTO(
        userId: 'user-1',
        equipmentId: 'eq-1',
        startsAt: now()->addDay()->toIso8601String(),
        endsAt: now()->addDays(1)->addHours(4)->toIso8601String(),
    );

    $action = app(CreateBookingAction::class);
    $result = $action->execute($dto);

    expect($result->totalPrice)->toBe('102.00')
        ->and($result->deposit)->toBe('10.20');
});

it('rejects booking when equipment is not available', function (): void {
    $this->mockCatalogClient(10.00, 'maintenance');

    $dto = new CreateBookingDTO(
        userId: 'user-1',
        equipmentId: 'eq-1',
        startsAt: now()->addDay()->toIso8601String(),
        endsAt: now()->addDays(2)->toIso8601String(),
    );

    $action = app(CreateBookingAction::class);

    $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    $action->execute($dto);
});

it('rejects booking when end time is before start time', function (): void {
    $dto = new CreateBookingDTO(
        userId: 'user-1',
        equipmentId: 'eq-1',
        startsAt: now()->addDays(2)->toIso8601String(),
        endsAt: now()->addDay()->toIso8601String(),
    );

    $action = app(CreateBookingAction::class);

    $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    $action->execute($dto);
});

it('uses fallback price when catalog service is unreachable', function (): void {
    $this->mockCatalogClientUnavailable();

    $dto = new CreateBookingDTO(
        userId: 'user-1',
        equipmentId: 'eq-1',
        startsAt: now()->addDay()->toIso8601String(),
        endsAt: now()->addDays(2)->toIso8601String(),
    );

    $action = app(CreateBookingAction::class);
    $result = $action->execute($dto);

    expect($result->totalPrice)->toBe('0.00');
});
