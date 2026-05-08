<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('updates equipment fields', function (): void {
    $category = Category::create(['name' => 'Old', 'slug' => 'old']);
    $newCategory = Category::create(['name' => 'New', 'slug' => 'new']);

    $equipment = Equipment::create([
        'category_id' => $category->id,
        'name' => 'Original',
        'slug' => 'original',
        'price_per_hour' => 10.00,
        'status' => 'available',
    ]);

    $response = $this->putJson('/api/equipment/' . $equipment->id, [
        'category_id' => $newCategory->id,
        'name' => 'Updated Name',
        'price_per_hour' => 20.00,
        'status' => 'maintenance',
        'specs' => ['color' => 'red'],
    ]);

    $response->assertOk()
        ->assertJsonPath('name', 'Updated Name')
        ->assertJsonPath('category_name', 'New')
        ->assertJsonPath('price_per_hour', '20.00')
        ->assertJsonPath('status', 'maintenance')
        ->assertJsonPath('specs.color', 'red');
});

it('rejects update with invalid status', function (): void {
    $category = Category::create(['name' => 'Test', 'slug' => 'test']);

    $equipment = Equipment::create([
        'category_id' => $category->id,
        'name' => 'Test',
        'slug' => 'test-eq',
        'price_per_hour' => 10.00,
        'status' => 'available',
    ]);

    $response = $this->putJson('/api/equipment/' . $equipment->id, [
        'status' => 'broken',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['status']);
});

it('rejects update with duplicate slug', function (): void {
    $category = Category::create(['name' => 'Test', 'slug' => 'test']);

    Equipment::create([
        'category_id' => $category->id,
        'name' => 'Other',
        'slug' => 'other-eq',
        'price_per_hour' => 10.00,
        'status' => 'available',
    ]);

    $equipment = Equipment::create([
        'category_id' => $category->id,
        'name' => 'Mine',
        'slug' => 'my-eq',
        'price_per_hour' => 15.00,
        'status' => 'available',
    ]);

    $response = $this->putJson('/api/equipment/' . $equipment->id, [
        'slug' => 'other-eq',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['slug']);
});

it('returns 404 for non-existent equipment', function (): void {
    $response = $this->putJson('/api/equipment/00000000-0000-0000-0000-000000000000', [
        'name' => 'Ghost',
    ]);

    $response->assertNotFound();
});
