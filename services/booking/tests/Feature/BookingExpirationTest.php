<?php

declare(strict_types=1);

use App\Bookings\Enums\BookingStatus;
use App\Bookings\Jobs\ProcessBookingExpiration;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('expires booking after 15 minutes in pending_payment', function (): void {
    $booking = Booking::create([
        'user_id' => 'user-1',
        'equipment_id' => 'eq-1',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDays(2),
        'total_price' => 100.00,
        'deposit' => 10.00,
        'status' => BookingStatus::PendingPayment,
        'created_at' => now()->subMinutes(16),
        'updated_at' => now()->subMinutes(16),
    ]);

    $job = new ProcessBookingExpiration($booking->id);
    $job->handle();

    $booking->refresh();

    expect($booking->status)->toBe(BookingStatus::Expired)
        ->and($booking->cancelled_at)->not()->toBeNull();
});

it('does not expire booking if less than 15 minutes', function (): void {
    $booking = Booking::create([
        'user_id' => 'user-1',
        'equipment_id' => 'eq-1',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDays(2),
        'total_price' => 100.00,
        'deposit' => 10.00,
        'status' => BookingStatus::PendingPayment,
        'created_at' => now()->subMinutes(10),
        'updated_at' => now()->subMinutes(10),
    ]);

    $job = new ProcessBookingExpiration($booking->id);
    $job->handle();

    $booking->refresh();

    expect($booking->status)->toBe(BookingStatus::PendingPayment);
});

it('does not expire booking that is already confirmed', function (): void {
    $booking = Booking::create([
        'user_id' => 'user-1',
        'equipment_id' => 'eq-1',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDays(2),
        'total_price' => 100.00,
        'deposit' => 10.00,
        'status' => BookingStatus::Confirmed,
        'created_at' => now()->subMinutes(20),
        'updated_at' => now()->subMinutes(20),
    ]);

    $job = new ProcessBookingExpiration($booking->id);
    $job->handle();

    $booking->refresh();

    expect($booking->status)->toBe(BookingStatus::Confirmed);
});

it('does nothing if booking does not exist', function (): void {
    $job = new ProcessBookingExpiration('non-existent-id');

    $job->handle();

    expect(true)->toBeTrue();
});
