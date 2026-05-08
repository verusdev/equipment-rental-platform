<?php

declare(strict_types=1);

use App\Models\Payment;
use App\Payments\Actions\CreatePaymentAction;
use App\Payments\DTO\CreatePaymentDTO;
use App\Payments\Events\PaymentCreatedEvent;
use Platform\Shared\Services\EventPublisher;

beforeEach(function (): void {
    $this->createPaymentAction = app(CreatePaymentAction::class);
});

test('create payment creates payment with pending status', function (): void {
    $eventPublisher = Mockery::mock(EventPublisher::class);
    app()->instance(EventPublisher::class, $eventPublisher);

    $eventPublisher->shouldReceive('publish')
        ->once()
        ->withArgs(function (PaymentCreatedEvent $event): bool {
            return $event->getEventName() === 'payment.created';
        });

    $dto = new CreatePaymentDTO(
        orderId: 'order-123',
        amount: 100.00,
        currency: 'USD',
        provider: 'stripe',
    );

    $payment = $this->createPaymentAction->execute($dto);

    expect($payment->status)->toBe('pending')
        ->and($payment->order_id)->toBe('order-123')
        ->and($payment->amount)->toBe('100.00')
        ->and($payment->currency)->toBe('USD')
        ->and($payment->provider)->toBe('stripe');
});
