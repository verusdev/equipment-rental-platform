<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\Payment;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class GetPaymentAction
{
    public function execute(string $id): Payment
    {
        $payment = Payment::find($id);

        if (! $payment) {
            throw (new ModelNotFoundException())->setModel(Payment::class, $id);
        }

        return $payment;
    }
}
