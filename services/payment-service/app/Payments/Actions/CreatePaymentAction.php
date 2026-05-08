<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\Payment;
use App\Payments\DTO\CreatePaymentDTO;
use App\Payments\Events\PaymentCreatedEvent;
use Platform\Shared\Services\EventPublisher;

class CreatePaymentAction
{
    public function __construct(
        private readonly EventPublisher $eventPublisher,
    ) {
    }

    public function execute(CreatePaymentDTO $dto): Payment
    {
        $payment = Payment::create([
            'id' => (string) str()->uuid(),
            'order_id' => $dto->orderId,
            'amount' => $dto->amount,
            'currency' => $dto->currency,
            'status' => 'pending',
            'provider' => $dto->provider,
        ]);

        $this->eventPublisher->publish(new PaymentCreatedEvent(
            paymentId: $payment->id,
            orderId: $payment->order_id,
            amount: $payment->amount,
            currency: $payment->currency,
            provider: $payment->provider,
        ));

        return $payment;
    }
}
