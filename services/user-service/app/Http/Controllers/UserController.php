<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Users\Actions\AuthenticateUserAction;
use App\Users\Actions\CreateUserAction;
use App\Users\DTO\CreateUserDTO;
use App\Users\DTO\LoginDTO;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class UserController extends Controller
{
    public function register(Request $request, CreateUserAction $action): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'min:8', 'confirmed'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $dto = new CreateUserDTO(
            email: $validated['email'],
            password: $validated['password'],
            firstName: $validated['first_name'],
            lastName: $validated['last_name'],
            phone: $validated['phone'] ?? null,
        );

        $result = $action->execute($dto);

        return response()->json($result->toArray(), 201);
    }

    public function login(Request $request, AuthenticateUserAction $action): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $dto = new LoginDTO(
            email: $validated['email'],
            password: $validated['password'],
        );

        $token = $action->execute($dto);

        return response()->json(['token' => $token]);
    }

    public function show(string $id, \App\Users\Actions\GetUserAction $action): JsonResponse
    {
        $result = $action->execute($id);

        return response()->json($result->toArray());
    }
}
