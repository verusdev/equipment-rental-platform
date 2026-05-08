<?php

declare(strict_types=1);

namespace App\Billing\Actions;

use App\Billing\DTO\InvoiceResponseDTO;
use App\Models\Invoice;

final readonly class GetInvoiceAction
{
    public function execute(string $id): InvoiceResponseDTO
    {
        $invoice = Invoice::findOrFail($id);

        return $this->toResponse($invoice);
    }

    public function executeByUser(string $userId): array
    {
        return Invoice::where('user_id', $userId)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Invoice $i): InvoiceResponseDTO => $this->toResponse($i))
            ->toArray();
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
