<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\Payment;
use App\Payments\Events\PaymentProcessedEvent;
use Platform\Shared\Idempotency\IdempotencyGuard;
use Platform\Shared\Services\EventPublisher;

class ProcessWebhookAction
{
    public function __construct(
        private readonly IdempotencyGuard $idempotencyGuard,
        private readonly EventPublisher $eventPublisher,
    ) {
    }

    public function execute(string $providerReference, string $status): void
    {
        if ($this->idempotencyGuard->isProcessed($providerReference)) {
            return;
        }

        $payment = Payment::where('provider_reference', $providerReference)->firstOrFail();

        $payment->update([
            'status' => $status,
            'paid_at' => $status === 'succeeded' ? now() : $payment->paid_at,
        ]);

        $this->idempotencyGuard->markAsProcessed($providerReference);

        $this->eventPublisher->publish(new PaymentProcessedEvent(
            paymentId: $payment->id,
            orderId: $payment->order_id,
            status: $payment->status,
        ));
    }
}
