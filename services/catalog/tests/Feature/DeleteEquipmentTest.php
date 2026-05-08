<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('deletes equipment (soft delete)', function (): void {
    $category = Category::create(['name' => 'Test', 'slug' => 'test']);

    $equipment = Equipment::create([
        'category_id' => $category->id,
        'name' => 'To Delete',
        'slug' => 'to-delete',
        'price_per_hour' => 10.00,
        'status' => 'available',
    ]);

    $response = $this->deleteJson('/api/equipment/' . $equipment->id);

    $response->assertOk()
        ->assertJsonPath('message', 'Equipment deleted');

    $this->assertSoftDeleted('equipment', ['id' => $equipment->id]);
});

it('returns 404 for already deleted equipment', function (): void {
    $category = Category::create(['name' => 'Test', 'slug' => 'test']);

    $equipment = Equipment::create([
        'category_id' => $category->id,
        'name' => 'Already Gone',
        'slug' => 'already-gone',
        'price_per_hour' => 10.00,
        'status' => 'available',
    ]);

    $equipment->delete();

    $response = $this->deleteJson('/api/equipment/' . $equipment->id);

    $response->assertNotFound();
});
