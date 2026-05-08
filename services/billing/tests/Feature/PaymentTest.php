<?php

declare(strict_types=1);

use App\Billing\Actions\CreateInvoiceAction;
use App\Billing\DTO\CreateInvoiceDTO;
use App\Billing\Enums\InvoiceStatus;
use App\Models\Invoice;
use Brick\Money\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates invoice with correct money calculation', function (): void {
    $dto = new CreateInvoiceDTO(
        bookingId: 'booking-1',
        userId: 'user-1',
        amount: '100.50',
        deposit: '10.25',
        currency: 'USD',
    );

    $action = app(CreateInvoiceAction::class);
    $result = $action->execute($dto);

    expect($result->status)->toBe(InvoiceStatus::Pending->value)
        ->and($result->amount)->toBe('100.50')
        ->and($result->deposit)->toBe('10.25')
        ->and($result->total)->toBe('110.75')
        ->and($result->currency)->toBe('USD');
});

it('handles rounding with HALF_UP mode', function (): void {
    $dto = new CreateInvoiceDTO(
        bookingId: 'booking-1',
        userId: 'user-1',
        amount: '100.555',
        deposit: '10.445',
        currency: 'USD',
    );

    $action = app(CreateInvoiceAction::class);
    $result = $action->execute($dto);

    expect($result->total)->toBe('111.00');
});

it('marks invoice as paid', function (): void {
    $invoice = Invoice::create([
        'booking_id' => 'booking-1',
        'user_id' => 'user-1',
        'amount' => 100.00,
        'deposit' => 10.00,
        'total' => 110.00,
        'currency' => 'USD',
        'status' => InvoiceStatus::Pending,
    ]);

    $invoice->markAsPaid();

    expect($invoice->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->paid_at)->not()->toBeNull();
});

it('returns money object', function (): void {
    $invoice = Invoice::create([
        'booking_id' => 'booking-1',
        'user_id' => 'user-1',
        'amount' => 100.00,
        'deposit' => 10.00,
        'total' => 110.00,
        'currency' => 'EUR',
        'status' => InvoiceStatus::Pending,
    ]);

    $money = $invoice->getMoneyAmount();

    expect($money->getAmount()->toFloat())->toBe(110.0)
        ->and($money->getCurrency()->getCurrencyCode())->toBe('EUR');
});

it('marks invoice as overdue', function (): void {
    $invoice = Invoice::create([
        'booking_id' => 'booking-1',
        'user_id' => 'user-1',
        'amount' => 100.00,
        'deposit' => 10.00,
        'total' => 110.00,
        'currency' => 'USD',
        'status' => InvoiceStatus::Pending,
    ]);

    $invoice->markAsOverdue();

    expect($invoice->status)->toBe(InvoiceStatus::Overdue);
});

it('processes payment via endpoint', function (): void {
    $invoice = Invoice::create([
        'booking_id' => 'booking-1',
        'user_id' => 'user-1',
        'amount' => 100.00,
        'deposit' => 10.00,
        'total' => 110.00,
        'currency' => 'USD',
        'status' => InvoiceStatus::Pending,
    ]);

    $response = $this->postJson('/api/payments/' . $invoice->id . '/pay');

    $response->assertOk()
        ->assertJsonPath('message', 'Payment successful');

    $invoice->refresh();
    expect($invoice->status)->toBe(InvoiceStatus::Paid);
});

it('returns 200 for already paid invoice', function (): void {
    $invoice = Invoice::create([
        'booking_id' => 'booking-1',
        'user_id' => 'user-1',
        'amount' => 100.00,
        'deposit' => 10.00,
        'total' => 110.00,
        'currency' => 'USD',
        'status' => InvoiceStatus::Paid,
        'paid_at' => now(),
    ]);

    $response = $this->postJson('/api/payments/' . $invoice->id . '/pay');

    $response->assertOk()
        ->assertJsonPath('message', 'Invoice already paid');
});
