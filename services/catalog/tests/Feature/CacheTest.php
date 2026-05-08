<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

it('caches list response and returns cached data', function (): void {
    $category = Category::create(['name' => 'Test', 'slug' => 'test']);

    Equipment::create([
        'category_id' => $category->id,
        'name' => 'Item',
        'slug' => 'item',
        'price_per_hour' => 10.00,
        'status' => 'available',
    ]);

    $this->getJson('/api/equipment');

    $cacheKey = 'equipment:list:page:1:per:15';

    expect(Cache::tags(['catalog_equipment'])->has($cacheKey))->toBeTrue();
});

it('caches single equipment by slug', function (): void {
    $category = Category::create(['name' => 'Test', 'slug' => 'test']);

    Equipment::create([
        'category_id' => $category->id,
        'name' => 'Cached',
        'slug' => 'cached-item',
        'price_per_hour' => 10.00,
        'status' => 'available',
    ]);

    $this->getJson('/api/equipment/cached-item');

    $cacheKey = 'equipment:slug:cached-item';

    expect(Cache::tags(['catalog_equipment'])->has($cacheKey))->toBeTrue();
});

it('invalidates cache on create', function (): void {
    $category = Category::create(['name' => 'Test', 'slug' => 'test']);

    $this->getJson('/api/equipment');

    $this->postJson('/api/equipment', [
        'category_id' => $category->id,
        'name' => 'New',
        'slug' => 'new-item',
        'price_per_hour' => 10.00,
    ]);

    expect(Cache::tags(['catalog_equipment'])->get('equipment:list:page:1:per:15'))->toBeNull();
});

it('invalidates cache on update', function (): void {
    $category = Category::create(['name' => 'Test', 'slug' => 'test']);

    $equipment = Equipment::create([
        'category_id' => $category->id,
        'name' => 'To Update',
        'slug' => 'to-update',
        'price_per_hour' => 10.00,
        'status' => 'available',
    ]);

    $this->getJson('/api/equipment');
    $this->getJson('/api/equipment/to-update');

    $this->putJson('/api/equipment/' . $equipment->id, ['name' => 'Updated']);

    expect(Cache::tags(['catalog_equipment'])->has('equipment:list:page:1:per:15'))->toBeFalse();
});

it('invalidates cache on delete', function (): void {
    $category = Category::create(['name' => 'Test', 'slug' => 'test']);

    $equipment = Equipment::create([
        'category_id' => $category->id,
        'name' => 'To Delete',
        'slug' => 'to-delete',
        'price_per_hour' => 10.00,
        'status' => 'available',
    ]);

    $this->getJson('/api/equipment');

    $this->deleteJson('/api/equipment/' . $equipment->id);

    expect(Cache::tags(['catalog_equipment'])->has('equipment:list:page:1:per:15'))->toBeFalse();
});
