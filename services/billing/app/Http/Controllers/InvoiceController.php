<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Billing\Actions\GetInvoiceAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class InvoiceController extends Controller
{
    public function index(Request $request, GetInvoiceAction $action): JsonResponse
    {
        $userId = $request->attributes->get('auth_user_id');

        $results = $action->executeByUser($userId);

        return response()->json(['data' => $results]);
    }

    public function show(string $id, GetInvoiceAction $action): JsonResponse
    {
        $result = $action->execute($id);

        return response()->json($result->toArray());
    }
}
