<?php

declare(strict_types=1);

namespace App\Billing\Events;

use App\Models\Invoice;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentFailed
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Invoice $invoice,
        public string $reason,
    ) {}

    public function invoiceId(): string
    {
        return $this->invoice->id;
    }

    public function bookingId(): string
    {
        return $this->invoice->booking_id;
    }
}
