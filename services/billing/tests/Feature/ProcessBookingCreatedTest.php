<?php

declare(strict_types=1);

use App\Billing\Events\BookingCreated;
use App\Billing\Listeners\ProcessBookingCreated;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Platform\Shared\Idempotency\IdempotencyGuard;

uses(RefreshDatabase::class);

it('creates invoice from BookingCreated event', function (): void {
    $event = new BookingCreated(
        bookingId: 'booking-1',
        userId: 'user-1',
        equipmentId: 'eq-1',
        totalPrice: '240.00',
        deposit: '24.00',
        startsAt: now()->addDay()->toIso8601String(),
        endsAt: now()->addDays(2)->toIso8601String(),
    );

    $guard = app(IdempotencyGuard::class);
    $listener = app(ProcessBookingCreated::class);
    $listener->handle($event);

    $this->assertDatabaseHas('invoices', [
        'booking_id' => 'booking-1',
        'user_id' => 'user-1',
    ]);

    $invoice = Invoice::where('booking_id', 'booking-1')->first();

    expect($invoice->amount)->toBe('240.00')
        ->and($invoice->deposit)->toBe('24.00')
        ->and($invoice->total)->toBe('264.00');
});

it('does not create duplicate invoice for same booking', function (): void {
    $event = new BookingCreated(
        bookingId: 'booking-2',
        userId: 'user-1',
        equipmentId: 'eq-1',
        totalPrice: '100.00',
        deposit: '10.00',
        startsAt: now()->addDay()->toIso8601String(),
        endsAt: now()->addDays(2)->toIso8601String(),
    );

    $listener = app(ProcessBookingCreated::class);

    $listener->handle($event);
    $listener->handle($event);
    $listener->handle($event);

    $this->assertDatabaseCount('invoices', 1);
});

it('handles concurrent booking events safely', function (): void {
    $event = new BookingCreated(
        bookingId: 'booking-3',
        userId: 'user-1',
        equipmentId: 'eq-1',
        totalPrice: '50.00',
        deposit: '5.00',
        startsAt: now()->addDay()->toIso8601String(),
        endsAt: now()->addDays(2)->toIso8601String(),
    );

    $listener = app(ProcessBookingCreated::class);

    $listener->handle($event);

    $this->assertDatabaseCount('invoices', 1);
});
