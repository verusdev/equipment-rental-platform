<?php

declare(strict_types=1);

namespace App\Billing\Listeners;

use App\Billing\Actions\CreateInvoiceAction;
use App\Billing\DTO\CreateInvoiceDTO;
use App\Billing\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Billing\Events\BookingCreated;
use Platform\Shared\Idempotency\IdempotencyGuard;

readonly class ProcessBookingCreated
{
    public function __construct(
        private CreateInvoiceAction $createInvoice,
        private IdempotencyGuard $idempotency,
    ) {}

    public function handle(BookingCreated $event): void
    {
        $booking = $event->booking;

        $key = "booking_created:{$booking->id}";

        $this->idempotency->try($key, function () use ($booking): void {
            if (Invoice::where('booking_id', $booking->id)->exists()) {
                return;
            }

            $dto = new CreateInvoiceDTO(
                bookingId: $booking->id,
                userId: $booking->user_id,
                amount: (string) $booking->total_price,
                deposit: (string) $booking->deposit,
            );

            $this->createInvoice->execute($dto);
        });
    }
}
