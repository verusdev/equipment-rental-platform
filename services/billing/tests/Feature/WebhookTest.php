<?php

declare(strict_types=1);

use App\Billing\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('processes webhook with unique idempotency key', function (): void {
    $invoice = Invoice::create([
        'booking_id' => 'booking-1',
        'user_id' => 'user-1',
        'amount' => 100.00,
        'deposit' => 10.00,
        'total' => 110.00,
        'currency' => 'USD',
        'status' => InvoiceStatus::Pending,
    ]);

    $response = $this->postJson('/api/webhooks/payment', [
        'idempotency_key' => 'unique-key-123',
        'invoice_id' => $invoice->id,
        'status' => 'paid',
    ]);

    $response->assertOk()
        ->assertJsonPath('message', 'Webhook processed');

    $invoice->refresh();
    expect($invoice->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->paid_at)->not()->toBeNull();
});

it('returns 200 for duplicate idempotency key without reprocessing', function (): void {
    $invoice = Invoice::create([
        'booking_id' => 'booking-1',
        'user_id' => 'user-1',
        'amount' => 100.00,
        'deposit' => 10.00,
        'total' => 110.00,
        'currency' => 'USD',
        'status' => InvoiceStatus::Pending,
    ]);

    $this->postJson('/api/webhooks/payment', [
        'idempotency_key' => 'dup-key-456',
        'invoice_id' => $invoice->id,
        'status' => 'paid',
    ]);

    $invoice->refresh();
    $firstPaidAt = $invoice->paid_at;

    $response = $this->postJson('/api/webhooks/payment', [
        'idempotency_key' => 'dup-key-456',
        'invoice_id' => $invoice->id,
        'status' => 'paid',
    ]);

    $response->assertOk()
        ->assertJsonPath('message', 'Already processed');

    $invoice->refresh();
    expect($invoice->paid_at)->toBe($firstPaidAt);
});

it('processes failed payment webhook', function (): void {
    $invoice = Invoice::create([
        'booking_id' => 'booking-1',
        'user_id' => 'user-1',
        'amount' => 100.00,
        'deposit' => 10.00,
        'total' => 110.00,
        'currency' => 'USD',
        'status' => InvoiceStatus::Pending,
    ]);

    $response = $this->postJson('/api/webhooks/payment', [
        'idempotency_key' => 'fail-key-789',
        'invoice_id' => $invoice->id,
        'status' => 'failed',
        'reason' => 'Card declined',
    ]);

    $response->assertOk()
        ->assertJsonPath('message', 'Webhook processed');

    $invoice->refresh();
    expect($invoice->status)->toBe(InvoiceStatus::Pending);
});

it('rejects webhook without idempotency key', function (): void {
    $invoice = Invoice::create([
        'booking_id' => 'booking-1',
        'user_id' => 'user-1',
        'amount' => 100.00,
        'deposit' => 10.00,
        'total' => 110.00,
        'currency' => 'USD',
        'status' => InvoiceStatus::Pending,
    ]);

    $response = $this->postJson('/api/webhooks/payment', [
        'invoice_id' => $invoice->id,
        'status' => 'paid',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['idempotency_key']);
});

it('rejects webhook with invalid status', function (): void {
    $invoice = Invoice::create([
        'booking_id' => 'booking-1',
        'user_id' => 'user-1',
        'amount' => 100.00,
        'deposit' => 10.00,
        'total' => 110.00,
        'currency' => 'USD',
        'status' => InvoiceStatus::Pending,
    ]);

    $response = $this->postJson('/api/webhooks/payment', [
        'idempotency_key' => 'invalid-status-key',
        'invoice_id' => $invoice->id,
        'status' => 'refunded',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['status']);
});
