<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

it('creates equipment with valid data', function (): void {
    $category = Category::create([
        'name' => 'Power Tools',
        'slug' => 'power-tools',
    ]);

    $response = $this->postJson('/api/equipment', [
        'category_id' => $category->id,
        'name' => 'Drill Machine',
        'slug' => 'drill-machine',
        'description' => 'Professional grade drill',
        'price_per_hour' => 25.50,
        'status' => 'available',
        'specs' => ['power' => '800W', 'weight' => '2.5kg'],
    ]);

    $response->assertCreated()
        ->assertJsonPath('name', 'Drill Machine')
        ->assertJsonPath('category_name', 'Power Tools')
        ->assertJsonPath('status', 'available')
        ->assertJsonPath('price_per_hour', '25.50')
        ->assertJsonPath('specs.power', '800W');

    $this->assertDatabaseHas('equipment', ['slug' => 'drill-machine']);
});

it('rejects creation with duplicate slug', function (): void {
    $category = Category::create(['name' => 'Test', 'slug' => 'test']);

    Equipment::create([
        'category_id' => $category->id,
        'name' => 'Existing',
        'slug' => 'duplicate-slug',
        'price_per_hour' => 10.00,
        'status' => 'available',
    ]);

    $response = $this->postJson('/api/equipment', [
        'category_id' => $category->id,
        'name' => 'Another',
        'slug' => 'duplicate-slug',
        'price_per_hour' => 15.00,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['slug']);
});

it('rejects creation without required fields', function (): void {
    $response = $this->postJson('/api/equipment', []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['category_id', 'name', 'slug', 'price_per_hour']);
});

it('rejects invalid status', function (): void {
    $category = Category::create(['name' => 'Test', 'slug' => 'test']);

    $response = $this->postJson('/api/equipment', [
        'category_id' => $category->id,
        'name' => 'Test Equipment',
        'slug' => 'test-equipment',
        'price_per_hour' => 10.00,
        'status' => 'invalid-status',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['status']);
});

it('defaults status to available', function (): void {
    $category = Category::create(['name' => 'Test', 'slug' => 'test']);

    $response = $this->postJson('/api/equipment', [
        'category_id' => $category->id,
        'name' => 'No Status',
        'slug' => 'no-status',
        'price_per_hour' => 10.00,
    ]);

    $response->assertCreated()
        ->assertJsonPath('status', 'available');
});
