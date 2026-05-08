<?php

declare(strict_types=1);

use App\Auth\Actions\SeedRolesAction;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    (new SeedRolesAction())->execute();
});

it('registers a user successfully', function (): void {
    $response = $this->postJson('/api/auth/register', [
        'email' => 'test@example.com',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
        'first_name' => 'John',
        'last_name' => 'Doe',
    ]);

    $response->assertCreated()
        ->assertJsonStructure([
            'user' => ['id', 'email', 'first_name', 'last_name', 'roles'],
            'tokens' => ['access_token', 'refresh_token', 'token_type', 'expires_in'],
        ])
        ->assertJsonPath('user.email', 'test@example.com')
        ->assertJsonPath('user.roles', ['user'])
        ->assertJsonPath('tokens.token_type', 'Bearer')
        ->assertJsonPath('tokens.expires_in', 900);

    $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
    $this->assertDatabaseCount('user_roles', 1);
});

it('rejects duplicate email', function (): void {
    $payload = [
        'email' => 'duplicate@example.com',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
        'first_name' => 'John',
        'last_name' => 'Doe',
    ];

    $this->postJson('/api/auth/register', $payload)->assertCreated();

    $response = $this->postJson('/api/auth/register', $payload);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

it('rejects weak password', function (): void {
    $response = $this->postJson('/api/auth/register', [
        'email' => 'weak@example.com',
        'password' => 'weak',
        'password_confirmation' => 'weak',
        'first_name' => 'John',
        'last_name' => 'Doe',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);
});

it('rejects password without digits', function (): void {
    $response = $this->postJson('/api/auth/register', [
        'email' => 'nodigit@example.com',
        'password' => 'abcdefgh',
        'password_confirmation' => 'abcdefgh',
        'first_name' => 'John',
        'last_name' => 'Doe',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);
});

it('rejects password without letters', function (): void {
    $response = $this->postJson('/api/auth/register', [
        'email' => 'noletter@example.com',
        'password' => '12345678',
        'password_confirmation' => '12345678',
        'first_name' => 'John',
        'last_name' => 'Doe',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);
});
