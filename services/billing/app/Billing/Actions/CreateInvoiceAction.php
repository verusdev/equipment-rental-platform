<?php

declare(strict_types=1);

namespace App\Billing\Actions;

use App\Billing\DTO\CreateInvoiceDTO;
use App\Billing\DTO\InvoiceResponseDTO;
use App\Billing\Enums\InvoiceStatus;
use App\Models\Invoice;
use Brick\Math\RoundingMode;
use Brick\Money\Money;

final readonly class CreateInvoiceAction
{
    public function execute(CreateInvoiceDTO $dto): InvoiceResponseDTO
    {
        $amount = Money::of($dto->amount, $dto->currency);
        $deposit = Money::of($dto->deposit, $dto->currency);

        $total = $amount->plus($deposit, RoundingMode::HALF_UP);

        $invoice = Invoice::create([
            'booking_id' => $dto->bookingId,
            'user_id' => $dto->userId,
            'amount' => $amount->getAmount()->toFloat(),
            'deposit' => $deposit->getAmount()->toFloat(),
            'total' => $total->getAmount()->toFloat(),
            'currency' => $dto->currency,
            'status' => InvoiceStatus::Pending,
        ]);

        return $this->toResponse($invoice);
    }

    private function toResponse(Invoice $invoice): InvoiceResponseDTO
    {
        return new InvoiceResponseDTO(
            id: $invoice->id,
            bookingId: $invoice->booking_id,
            userId: $invoice->user_id,
            amount: $invoice->amount,
            deposit: $invoice->deposit,
            total: $invoice->total,
            currency: $invoice->currency,
            status: $invoice->status,
            paidAt: $invoice->paid_at?->toIso8601String(),
            createdAt: $invoice->created_at->toIso8601String(),
        );
    }
}
