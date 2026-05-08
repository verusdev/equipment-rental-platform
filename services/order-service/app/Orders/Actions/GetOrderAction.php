<?php declare(strict_types=1);

namespace App\Orders\Actions;

use App\Models\Order;
use App\Orders\DTO\OrderResponseDTO;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class GetOrderAction
{
    public function execute(string $id): OrderResponseDTO
    {
        $order = Order::find($id);

        if (! $order) {
            throw new ModelNotFoundException('Order not found');
        }

        return new OrderResponseDTO(
            id: $order->id,
            userId: $order->user_id,
            equipmentId: $order->equipment_id,
            startDate: $order->start_date->toDateString(),
            endDate: $order->end_date->toDateString(),
            totalPrice: $order->total_price,
            currency: $order->currency,
            status: $order->status,
            createdAt: $order->created_at->toDateTimeString(),
        );
    }
}
