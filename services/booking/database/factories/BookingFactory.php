<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Bookings\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        return [
            'user_id' => fake()->uuid(),
            'equipment_id' => fake()->uuid(),
            'starts_at' => now()->addDays(fake()->numberBetween(1, 30)),
            'ends_at' => now()->addDays(fake()->numberBetween(31, 60)),
            'total_price' => fake()->randomFloat(2, 10, 500),
            'deposit' => fake()->randomFloat(2, 1, 50),
            'status' => fake()->randomElement(BookingStatus::cases())->value,
        ];
    }

    public function pendingPayment(): self
    {
        return $this->state(['status' => BookingStatus::PendingPayment]);
    }

    public function confirmed(): self
    {
        return $this->state(['status' => BookingStatus::Confirmed]);
    }
}
