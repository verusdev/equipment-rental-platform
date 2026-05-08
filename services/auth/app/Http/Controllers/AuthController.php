<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\Actions\AuthenticateUserAction;
use App\Auth\Actions\GetMeAction;
use App\Auth\Actions\RefreshTokenAction;
use App\Auth\Actions\RegisterUserAction;
use App\Auth\DTO\LoginDTO;
use App\Auth\DTO\RegisterDTO;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Authentication
 *
 * Endpoints for user registration, login, and token management.
 */
final readonly class AuthController extends Controller
{
    /**
     * Register a new user
     *
     * Creates a new user account and returns JWT access/refresh tokens.
     *
     * @bodyParam email string required Valid email address. Example: john@example.com
     * @bodyParam password string required Minimum 8 characters with letters and digits. Example: Password123
     * @bodyParam password_confirmation string required Must match password. Example: Password123
     * @bodyParam first_name string required User first name. Example: John
     * @bodyParam last_name string required User last name. Example: Doe
     * @bodyParam phone string nullable Phone number. Example: +1234567890
     *
     * @response 201 {
     *   "user": {
     *     "id": "a1b2c3d4-...",
     *     "email": "john@example.com",
     *     "first_name": "John",
     *     "last_name": "Doe",
     *     "roles": ["user"]
     *   },
     *   "tokens": {
     *     "access_token": "eyJ...",
     *     "refresh_token": "eyJ...",
     *     "token_type": "Bearer",
     *     "expires_in": 900
     *   }
     * }
     *
     * @response 422 {
     *   "message": "The email has already been taken.",
     *   "errors": {
     *     "email": ["The email has already been taken."]
     *   }
     * }
     */
    public function register(Request $request, RegisterUserAction $action): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'min:8', 'confirmed', 'regex:/^(?=.*[a-zA-Z])(?=.*\d).+$/'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $dto = new RegisterDTO(
            email: $validated['email'],
            password: $validated['password'],
            firstName: $validated['first_name'],
            lastName: $validated['last_name'],
            phone: $validated['phone'] ?? null,
        );

        $result = $action->execute($dto);

        return response()->json([
            'user' => $result['user']->toArray(),
            'tokens' => $result['tokens']->toArray(),
        ], 201);
    }

    /**
     * Login
     *
     * Authenticates user and returns JWT tokens.
     *
     * @bodyParam email string required User email. Example: john@example.com
     * @bodyParam password string required User password. Example: Password123
     *
     * @response 200 {
     *   "user": {
     *     "id": "a1b2c3d4-...",
     *     "email": "john@example.com",
     *     "roles": ["user"]
     *   },
     *   "tokens": {
     *     "access_token": "eyJ...",
     *     "refresh_token": "eyJ...",
     *     "token_type": "Bearer",
     *     "expires_in": 900
     *   }
     * }
     *
     * @response 401 {
     *   "message": "Invalid credentials"
     * }
     */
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

        $result = $action->execute($dto);

        return response()->json([
            'user' => $result['user']->toArray(),
            'tokens' => $result['tokens']->toArray(),
        ]);
    }

    /**
     * Refresh tokens
     *
     * Exchanges a valid refresh token for a new access/refresh token pair.
     *
     * @bodyParam refresh_token string required Valid refresh token. Example: eyJ...
     *
     * @response 200 {
     *   "access_token": "eyJ...",
     *   "refresh_token": "eyJ...",
     *   "token_type": "Bearer",
     *   "expires_in": 900
     * }
     *
     * @response 401 {
     *   "message": "Invalid token type"
     * }
     */
    public function refresh(Request $request, RefreshTokenAction $action): JsonResponse
    {
        $validated = $request->validate([
            'refresh_token' => ['required', 'string'],
        ]);

        $result = $action->execute($validated['refresh_token']);

        return response()->json($result->toArray());
    }

    /**
     * Get current user
     *
     * Returns the authenticated user's profile.
     *
     * @authenticated
     *
     * @response 200 {
     *   "id": "a1b2c3d4-...",
     *   "email": "john@example.com",
     *   "first_name": "John",
     *   "last_name": "Doe",
     *   "roles": ["user"]
     * }
     *
     * @response 401 {
     *   "message": "Token not provided"
     * }
     */
    public function me(Request $request, GetMeAction $action): JsonResponse
    {
        $userId = $request->attributes->get('auth_user_id');

        $result = $action->execute($userId);

        return response()->json($result->toArray());
    }
}
