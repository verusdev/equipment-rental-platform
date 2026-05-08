<?php

declare(strict_types=1);

namespace App\Models;

use App\Bookings\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'equipment_id',
        'starts_at',
        'ends_at',
        'total_price',
        'deposit',
        'status',
        'version',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'total_price' => 'decimal:2',
            'deposit' => 'decimal:2',
            'status' => BookingStatus::class,
            'cancelled_at' => 'datetime',
        ];
    }

    public function transitionTo(BookingStatus $newStatus): void
    {
        /** @var BookingStatus $current */
        $current = $this->status;

        if (! $current->canTransitionTo($newStatus)) {
            throw new \DomainException(
                "Cannot transition from {$current->value} to {$newStatus->value}",
            );
        }

        $this->status = $newStatus;

        if ($newStatus === BookingStatus::Cancelled) {
            $this->cancelled_at = now();
        }

        $this->version += 1;
        $this->save();
    }

    public function isExpired(): bool
    {
        return $this->status === BookingStatus::PendingPayment
            && $this->created_at->diffInMinutes(now()) >= 15;
    }
}
