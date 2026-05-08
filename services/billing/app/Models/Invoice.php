<?php

declare(strict_types=1);

namespace App\Models;

use App\Billing\Enums\InvoiceStatus;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'booking_id',
        'user_id',
        'amount',
        'deposit',
        'total',
        'currency',
        'status',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
        ];
    }

    public function getMoneyAmount(): Money
    {
        return Money::of($this->total, $this->currency);
    }

    public function markAsPaid(): void
    {
        $this->status = InvoiceStatus::Paid;
        $this->paid_at = now();
        $this->save();
    }

    public function markAsOverdue(): void
    {
        $this->status = InvoiceStatus::Overdue;
        $this->save();
    }
}
