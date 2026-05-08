<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Payments\Actions\CreatePaymentAction;
use App\Payments\Actions\GetPaymentAction;
use App\Payments\Actions\ProcessWebhookAction;
use App\Payments\DTO\CreatePaymentDTO;
use App\Payments\DTO\PaymentResponseDTO;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function store(Request $request, CreatePaymentAction $action): JsonResponse
    {
        $dto = new CreatePaymentDTO(
            orderId: $request->input('order_id'),
            amount: (float) $request->input('amount'),
            currency: $request->input('currency', 'USD'),
            provider: $request->input('provider'),
        );

        $payment = $action->execute($dto);

        return response()->json($this->toResponse($payment), 201);
    }

    public function show(string $id, GetPaymentAction $action): JsonResponse
    {
        $payment = $action->execute($id);

        return response()->json($this->toResponse($payment));
    }

    public function webhook(Request $request, ProcessWebhookAction $action): JsonResponse
    {
        $action->execute(
            providerReference: $request->input('provider_reference'),
            status: $request->input('status'),
        );

        return response()->json(['message' => 'Webhook processed']);
    }

    private function toResponse(Payment $payment): PaymentResponseDTO
    {
        return new PaymentResponseDTO(
            id: $payment->id,
            orderId: $payment->order_id,
            amount: (float) $payment->amount,
            currency: $payment->currency,
            status: $payment->status,
            provider: $payment->provider,
            providerReference: $payment->provider_reference,
            paidAt: $payment->paid_at?->toIso8601String(),
            createdAt: $payment->created_at->toIso8601String(),
        );
    }
}
