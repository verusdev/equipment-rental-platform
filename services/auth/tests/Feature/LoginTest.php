<?php

declare(strict_types=1);

use App\Auth\Actions\SeedRolesAction;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    (new SeedRolesAction())->execute();
});

it('logs in with valid credentials', function (): void {
    /** @var Role $role */
    $role = Role::where('name', 'user')->first();

    $user = User::create([
        'email' => 'login@example.com',
        'password_hash' => Hash::make('Password123'),
        'first_name' => 'Jane',
        'last_name' => 'Doe',
    ]);

    $user->roles()->attach($role->id);

    $response = $this->postJson('/api/auth/login', [
        'email' => 'login@example.com',
        'password' => 'Password123',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'user' => ['id', 'email', 'first_name', 'last_name', 'roles'],
            'tokens' => ['access_token', 'refresh_token', 'token_type', 'expires_in'],
        ])
        ->assertJsonPath('user.email', 'login@example.com');
});

it('rejects invalid email', function (): void {
    $response = $this->postJson('/api/auth/login', [
        'email' => 'nonexistent@example.com',
        'password' => 'Password123',
    ]);

    $response->assertUnauthorized()
        ->assertJsonPath('message', 'Invalid credentials');
});

it('rejects invalid password', function (): void {
    /** @var Role $role */
    $role = Role::where('name', 'user')->first();

    $user = User::create([
        'email' => 'wrongpass@example.com',
        'password_hash' => Hash::make('Password123'),
        'first_name' => 'Jane',
        'last_name' => 'Doe',
    ]);

    $user->roles()->attach($role->id);

    $response = $this->postJson('/api/auth/login', [
        'email' => 'wrongpass@example.com',
        'password' => 'WrongPassword1',
    ]);

    $response->assertUnauthorized()
        ->assertJsonPath('message', 'Invalid credentials');
});
