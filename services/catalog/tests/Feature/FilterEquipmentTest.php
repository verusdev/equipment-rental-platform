<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tools = Category::create(['name' => 'Power Tools', 'slug' => 'power-tools']);
    $this->hand = Category::create(['name' => 'Hand Tools', 'slug' => 'hand-tools']);

    Equipment::create(['category_id' => $this->tools->id, 'name' => 'Drill', 'slug' => 'drill', 'price_per_hour' => 25.00, 'status' => 'available']);
    Equipment::create(['category_id' => $this->tools->id, 'name' => 'Saw', 'slug' => 'saw', 'price_per_hour' => 30.00, 'status' => 'maintenance']);
    Equipment::create(['category_id' => $this->hand->id, 'name' => 'Hammer', 'slug' => 'hammer', 'price_per_hour' => 5.00, 'status' => 'available']);
    Equipment::create(['category_id' => $this->hand->id, 'name' => 'Wrench', 'slug' => 'wrench', 'price_per_hour' => 8.00, 'status' => 'available']);
});

it('lists all equipment with pagination', function (): void {
    $response = $this->getJson('/api/equipment?per_page=2');

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('total', 4)
        ->assertJsonPath('per_page', 2)
        ->assertJsonPath('last_page', 2);
});

it('filters by category', function (): void {
    $response = $this->getJson('/api/equipment?category_id=' . $this->tools->id);

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('total', 2);

    collect($response->json('data'))->each(fn ($item) => expect($item['category_name'])->toBe('Power Tools'));
});

it('filters by status', function (): void {
    $response = $this->getJson('/api/equipment?status=available');

    $response->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('total', 3);
});

it('filters by category and status combined', function (): void {
    $response = $this->getJson('/api/equipment?category_id=' . $this->hand->id . '&status=available');

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('total', 2);
});

it('returns equipment by slug', function (): void {
    $response = $this->getJson('/api/equipment/drill');

    $response->assertOk()
        ->assertJsonPath('name', 'Drill')
        ->assertJsonPath('slug', 'drill')
        ->assertJsonPath('category_name', 'Power Tools');
});

it('returns 404 for non-existent slug', function (): void {
    $response = $this->getJson('/api/equipment/non-existent');

    $response->assertNotFound();
});

it('returns empty busy-slots array', function (): void {
    $equipment = Equipment::first();

    $response = $this->getJson('/api/equipment/' . $equipment->id . '/busy-slots');

    $response->assertOk()
        ->assertJsonPath('slots', []);
});
