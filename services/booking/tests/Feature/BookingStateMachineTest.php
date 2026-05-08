<?php

declare(strict_types=1);

use App\Bookings\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->booking = Booking::create([
        'user_id' => 'user-1',
        'equipment_id' => 'eq-1',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDays(2),
        'total_price' => 100.00,
        'deposit' => 10.00,
        'status' => BookingStatus::PendingPayment,
    ]);
});

it('transitions from pending_payment to confirmed', function (): void {
    $this->booking->transitionTo(BookingStatus::Confirmed);

    expect($this->booking->status)->toBe(BookingStatus::Confirmed)
        ->and($this->booking->version)->toBe(2);
});

it('transitions from confirmed to active', function (): void {
    $this->booking->transitionTo(BookingStatus::Confirmed);
    $this->booking->transitionTo(BookingStatus::Active);

    expect($this->booking->status)->toBe(BookingStatus::Active);
});

it('transitions from active to returned', function (): void {
    $this->booking->transitionTo(BookingStatus::Confirmed);
    $this->booking->transitionTo(BookingStatus::Active);
    $this->booking->transitionTo(BookingStatus::Returned);

    expect($this->booking->status)->toBe(BookingStatus::Returned);
});

it('transitions from returned to closed', function (): void {
    $this->booking->transitionTo(BookingStatus::Confirmed);
    $this->booking->transitionTo(BookingStatus::Active);
    $this->booking->transitionTo(BookingStatus::Returned);
    $this->booking->transitionTo(BookingStatus::Closed);

    expect($this->booking->status)->toBe(BookingStatus::Closed);
});

it('allows cancellation from pending_payment', function (): void {
    $this->booking->transitionTo(BookingStatus::Cancelled);

    expect($this->booking->status)->toBe(BookingStatus::Cancelled)
        ->and($this->booking->cancelled_at)->not()->toBeNull();
});

it('allows cancellation from confirmed', function (): void {
    $this->booking->transitionTo(BookingStatus::Confirmed);
    $this->booking->transitionTo(BookingStatus::Cancelled);

    expect($this->booking->status)->toBe(BookingStatus::Cancelled);
});

it('rejects transition from cancelled to any status', function (): void {
    $this->booking->transitionTo(BookingStatus::Cancelled);

    expect(fn () => $this->booking->transitionTo(BookingStatus::Confirmed))
        ->toThrow(\DomainException::class);
});

it('rejects transition from closed to any status', function (): void {
    $this->booking->transitionTo(BookingStatus::Confirmed);
    $this->booking->transitionTo(BookingStatus::Active);
    $this->booking->transitionTo(BookingStatus::Returned);
    $this->booking->transitionTo(BookingStatus::Closed);

    expect(fn () => $this->booking->transitionTo(BookingStatus::Active))
        ->toThrow(\DomainException::class);
});

it('rejects transition from expired to any status', function (): void {
    $this->booking->transitionTo(BookingStatus::Expired);

    expect(fn () => $this->booking->transitionTo(BookingStatus::Confirmed))
        ->toThrow(\DomainException::class);
});

it('rejects invalid transition: pending_payment to active', function (): void {
    expect(fn () => $this->booking->transitionTo(BookingStatus::Active))
        ->toThrow(\DomainException::class);
});

it('rejects invalid transition: draft to active', function (): void {
    $draft = Booking::create([
        'user_id' => 'user-1',
        'equipment_id' => 'eq-2',
        'starts_at' => now()->addDays(3),
        'ends_at' => now()->addDays(4),
        'total_price' => 50.00,
        'deposit' => 5.00,
        'status' => BookingStatus::Draft,
    ]);

    expect(fn () => $draft->transitionTo(BookingStatus::Active))
        ->toThrow(\DomainException::class);
});

it('increments version on each transition', function (): void {
    expect($this->booking->version)->toBe(1);

    $this->booking->transitionTo(BookingStatus::Confirmed);
    expect($this->booking->version)->toBe(2);

    $this->booking->transitionTo(BookingStatus::Active);
    expect($this->booking->version)->toBe(3);

    $this->booking->transitionTo(BookingStatus::Returned);
    expect($this->booking->version)->toBe(4);
});
