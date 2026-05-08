<?php

declare(strict_types=1);

use App\Bookings\Enums\BookingStatus;
use App\Bookings\Listeners\ProcessPaymentConfirmed;
use App\Bookings\Listeners\ProcessPaymentFailed;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('confirms booking when payment is confirmed', function (): void {
    $booking = Booking::create([
        'user_id' => 'user-1',
        'equipment_id' => 'eq-1',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDays(2),
        'total_price' => 100.00,
        'deposit' => 10.00,
        'status' => BookingStatus::PendingPayment,
    ]);

    $listener = app(ProcessPaymentConfirmed::class);

    $listener->handle([
        'booking_id' => $booking->id,
        'invoice_id' => 'invoice-1',
        'amount' => '110.00',
        'currency' => 'USD',
    ]);

    $booking->refresh();

    expect($booking->status)->toBe(BookingStatus::Confirmed);
});

it('cancels booking when payment fails', function (): void {
    $booking = Booking::create([
        'user_id' => 'user-1',
        'equipment_id' => 'eq-1',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDays(2),
        'total_price' => 100.00,
        'deposit' => 10.00,
        'status' => BookingStatus::PendingPayment,
    ]);

    $listener = app(ProcessPaymentFailed::class);

    $listener->handle([
        'booking_id' => $booking->id,
        'invoice_id' => 'invoice-1',
        'reason' => 'Card declined',
    ]);

    $booking->refresh();

    expect($booking->status)->toBe(BookingStatus::Cancelled);
});

it('does nothing if booking not found', function (): void {
    $listener = app(ProcessPaymentConfirmed::class);

    $listener->handle([
        'booking_id' => 'non-existent',
        'invoice_id' => 'invoice-1',
        'amount' => '100.00',
        'currency' => 'USD',
    ]);

    expect(true)->toBeTrue();
});

it('does not change status if booking already confirmed', function (): void {
    $booking = Booking::create([
        'user_id' => 'user-1',
        'equipment_id' => 'eq-1',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDays(2),
        'total_price' => 100.00,
        'deposit' => 10.00,
        'status' => BookingStatus::Confirmed,
    ]);

    $listener = app(ProcessPaymentConfirmed::class);
    $listener->handle(['booking_id' => $booking->id]);

    $booking->refresh();

    expect($booking->status)->toBe(BookingStatus::Confirmed);
});

it('does not cancel if booking is not pending_payment', function (): void {
    $booking = Booking::create([
        'user_id' => 'user-1',
        'equipment_id' => 'eq-1',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDays(2),
        'total_price' => 100.00,
        'deposit' => 10.00,
        'status' => BookingStatus::Confirmed,
    ]);

    $listener = app(ProcessPaymentFailed::class);
    $listener->handle(['booking_id' => $booking->id]);

    $booking->refresh();

    expect($booking->status)->toBe(BookingStatus::Confirmed);
});
