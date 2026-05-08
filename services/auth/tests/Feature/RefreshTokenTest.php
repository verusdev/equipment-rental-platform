<?php

declare(strict_types=1);

use App\Auth\Actions\SeedRolesAction;
use App\Jwt\JwtProvider;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    (new SeedRolesAction())->execute();
});

it('refreshes token successfully', function (): void {
    /** @var Role $role */
    $role = Role::where('name', 'user')->first();

    $user = User::create([
        'email' => 'refresh@example.com',
        'password_hash' => Hash::make('Password123'),
        'first_name' => 'Jane',
        'last_name' => 'Doe',
    ]);

    $user->roles()->attach($role->id);

    $jwtProvider = app(JwtProvider::class);
    $refreshToken = $jwtProvider->generateRefreshToken($user->id);

    $response = $this->postJson('/api/auth/refresh', [
        'refresh_token' => $refreshToken,
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'access_token',
            'refresh_token',
            'token_type',
            'expires_in',
        ]);
});

it('rejects expired refresh token', function (): void {
    $expiredToken = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJhdXRoLXNlcnZpY2UiLCJzdWIiOiJ0ZXN0IiwiaWF0IjoxNjAwMDAwMDAwLCJleHAiOjE2MDAwMDAwMDEsInR5cGUiOiJyZWZyZXNoIn0.expired';

    $response = $this->postJson('/api/auth/refresh', [
        'refresh_token' => $expiredToken,
    ]);

    $response->assertUnauthorized();
});

it('rejects access token used as refresh', function (): void {
    $jwtProvider = app(JwtProvider::class);
    $accessToken = $jwtProvider->generateAccessToken('test-user-id', 'user');

    $response = $this->postJson('/api/auth/refresh', [
        'refresh_token' => $accessToken,
    ]);

    $response->assertUnauthorized()
        ->assertJsonPath('message', 'Invalid token type');
});

it('rejects missing refresh token', function (): void {
    $response = $this->postJson('/api/auth/refresh', []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['refresh_token']);
});
