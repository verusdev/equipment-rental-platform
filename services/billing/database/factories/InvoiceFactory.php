<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Billing\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        $amount = fake()->randomFloat(2, 10, 500);
        $deposit = fake()->randomFloat(2, 1, 50);

        return [
            'booking_id' => fake()->uuid(),
            'user_id' => fake()->uuid(),
            'amount' => $amount,
            'deposit' => $deposit,
            'total' => $amount + $deposit,
            'currency' => 'USD',
            'status' => fake()->randomElement(InvoiceStatus::cases())->value,
        ];
    }

    public function pending(): self
    {
        return $this->state(['status' => InvoiceStatus::Pending]);
    }

    public function paid(): self
    {
        return $this->state([
            'status' => InvoiceStatus::Paid,
            'paid_at' => now(),
        ]);
    }
}
