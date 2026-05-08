<?php declare(strict_types=1);

namespace App\Orders\Actions;

use App\Models\Order;
use App\Orders\DTO\CreateOrderDTO;
use App\Orders\DTO\OrderResponseDTO;
use App\Orders\Events\OrderCreatedEvent;
use Platform\Shared\Contracts\EventPublisher;

class CreateOrderAction
{
    public function __construct(
        private readonly EventPublisher $eventPublisher,
    ) {
    }

    public function execute(CreateOrderDTO $dto): OrderResponseDTO
    {
        $totalPrice = $this->calculateTotalPrice($dto);

        $order = Order::create([
            'user_id' => $dto->userId,
            'equipment_id' => $dto->equipmentId,
            'start_date' => $dto->startDate,
            'end_date' => $dto->endDate,
            'total_price' => $totalPrice,
            'currency' => 'USD',
            'status' => 'pending',
        ]);

        $this->eventPublisher->publish(
            new OrderCreatedEvent(
                $order->user_id,
                $order->equipment_id,
                $order->total_price,
            ),
        );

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

    private function calculateTotalPrice(CreateOrderDTO $dto): string
    {
        return '0.00';
    }
}
