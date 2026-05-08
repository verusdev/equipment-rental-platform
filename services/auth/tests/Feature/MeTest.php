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

it('returns authenticated user profile', function (): void {
    /** @var Role $role */
    $role = Role::where('name', 'user')->first();

    $user = User::create([
        'email' => 'me@example.com',
        'password_hash' => Hash::make('Password123'),
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'phone' => '+1234567890',
    ]);

    $user->roles()->attach($role->id);

    $jwtProvider = app(JwtProvider::class);
    $accessToken = $jwtProvider->generateAccessToken($user->id, 'user');

    $response = $this->getJson('/api/auth/me', [
        'Authorization' => 'Bearer ' . $accessToken,
    ]);

    $response->assertOk()
        ->assertJsonPath('email', 'me@example.com')
        ->assertJsonPath('first_name', 'Jane')
        ->assertJsonPath('last_name', 'Doe')
        ->assertJsonPath('phone', '+1234567890')
        ->assertJsonPath('roles', ['user']);
});

it('rejects request without token', function (): void {
    $response = $this->getJson('/api/auth/me');

    $response->assertUnauthorized()
        ->assertJsonPath('message', 'Token not provided');
});

it('rejects request with invalid token', function (): void {
    $response = $this->getJson('/api/auth/me', [
        'Authorization' => 'Bearer invalid.token.here',
    ]);

    $response->assertUnauthorized()
        ->assertJsonPath('message', 'Invalid token');
});

it('rejects request with expired token', function (): void {
    $response = $this->getJson('/api/auth/me', [
        'Authorization' => 'Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJhdXRoLXNlcnZpY2UiLCJzdWIiOiJ0ZXN0IiwiaWF0IjoxNjAwMDAwMDAwLCJleHAiOjE2MDAwMDAwMDEsInJvbGUiOiJ1c2VyIn0.expired',
    ]);

    $response->assertUnauthorized();
});
