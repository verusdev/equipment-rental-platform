<?php declare(strict_types=1);

namespace App\Http\Controllers;

use App\Orders\Actions\CreateOrderAction;
use App\Orders\Actions\GetOrderAction;
use App\Orders\DTO\CreateOrderDTO;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class OrderController extends Controller
{
    public function store(Request $request, CreateOrderAction $action): JsonResponse
    {
        $dto = new CreateOrderDTO(
            userId: $request->user()->id,
            equipmentId: $request->string('equipment_id'),
            startDate: $request->string('start_date'),
            endDate: $request->string('end_date'),
        );

        $result = $action->execute($dto);

        return response()->json($result, 201);
    }

    public function show(string $id, GetOrderAction $action): JsonResponse
    {
        $result = $action->execute($id);

        return response()->json($result);
    }

    public function index(): JsonResponse
    {
        $orders = Collection::empty();

        return response()->json($orders);
    }
}
