<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Billing\Events\PaymentConfirmed;
use App\Billing\Events\PaymentFailed;
use App\Billing\Integration\PaymentConfirmedDomainEvent;
use App\Billing\Integration\PaymentFailedDomainEvent;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Platform\Shared\Events\EventPublisher;
use Platform\Shared\Idempotency\IdempotencyGuard;

/**
 * @group Payments
 *
 * Payment processing and webhook handling.
 */
final readonly class PaymentController extends Controller
{
    public function __construct(
        private EventPublisher $eventPublisher,
        private IdempotencyGuard $idempotency,
    ) {}

    /**
     * Pay invoice
     *
     * Marks an invoice as paid and emits payment.confirmed event.
     *
     * @authenticated
     *
     * @urlParam invoice_id string required Invoice UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "message": "Payment successful",
     *   "invoice": {"id": "...", "status": "paid"}
     * }
     *
     * @response 200 {
     *   "message": "Invoice already paid"
     * }
     *
     * @response 404 {
     *   "message": "No query results for model [Invoice]"
     * }
     */
    public function pay(string $invoiceId): JsonResponse
    {
        $invoice = Invoice::findOrFail($invoiceId);

        if ($invoice->status === 'paid') {
            return response()->json(['message' => 'Invoice already paid'], 200);
        }

        $invoice->markAsPaid();

        PaymentConfirmed::dispatch($invoice);

        $this->eventPublisher->publish(
            new PaymentConfirmedDomainEvent(
                aggregateId: $invoice->id,
                invoiceId: $invoice->id,
                bookingId: $invoice->booking_id,
                amount: (string) $invoice->total,
                currency: $invoice->currency,
            ),
        );

        return response()->json([
            'message' => 'Payment successful',
            'invoice' => $invoice->load('id'),
        ]);
    }

    /**
     * Payment webhook
     *
     * Receives webhook notifications from payment gateway.
     * Idempotent — same `idempotency_key` returns 200 without reprocessing.
     *
     * @unauthenticated
     *
     * @bodyParam idempotency_key string required Unique webhook event key. Example: wh_evt_abc123
     * @bodyParam invoice_id string required Invoice UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     * @bodyParam status string required Payment status. Enum: `paid`, `failed`. Example: paid
     * @bodyParam reason string nullable Failure reason. Example: Card declined
     *
     * @response 200 {
     *   "message": "Webhook processed"
     * }
     *
     * @response 200 {
     *   "message": "Already processed"
     * }
     *
     * @response 422 {
     *   "message": "The idempotency key field is required.",
     *   "errors": {"idempotency_key": ["The idempotency key field is required."]}
     * }
     */
    public function webhook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:255'],
            'invoice_id' => ['required', 'uuid'],
            'status' => ['required', 'in:paid,failed'],
            'reason' => ['nullable', 'string'],
        ]);

        $idempotencyKey = $validated['idempotency_key'];

        $processed = $this->idempotency->try($idempotencyKey);

        if (! $processed) {
            return response()->json(['message' => 'Already processed'], 200);
        }

        $invoice = Invoice::findOrFail($validated['invoice_id']);

        if ($validated['status'] === 'paid') {
            $invoice->markAsPaid();

            PaymentConfirmed::dispatch($invoice);

            $this->eventPublisher->publish(
                new PaymentConfirmedDomainEvent(
                    aggregateId: $invoice->id,
                    invoiceId: $invoice->id,
                    bookingId: $invoice->booking_id,
                    amount: (string) $invoice->total,
                    currency: $invoice->currency,
                ),
            );
        } else {
            $reason = $validated['reason'] ?? 'Payment failed';

            PaymentFailed::dispatch($invoice, $reason);

            $this->eventPublisher->publish(
                new PaymentFailedDomainEvent(
                    aggregateId: $invoice->id,
                    invoiceId: $invoice->id,
                    bookingId: $invoice->booking_id,
                    reason: $reason,
                ),
            );
        }

        return response()->json(['message' => 'Webhook processed']);
    }
}
