<?php declare(strict_types=1);

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('can create order', function (): void {
    $user = createUser();

    $response = $this->actingAs($user)->postJson('/api/v1/orders', [
        'equipment_id' => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890',
        'start_date' => '2026-01-01',
        'end_date' => '2026-01-07',
    ]);

    $response->assertCreated();
    $response->assertJsonStructure([
        'id',
        'userId',
        'equipmentId',
        'startDate',
        'endDate',
        'totalPrice',
        'currency',
        'status',
        'createdAt',
    ]);
    $response->assertJsonPath('status', 'pending');
});

test('requires authentication to create order', function (): void {
    $response = $this->postJson('/api/v1/orders', [
        'equipment_id' => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890',
        'start_date' => '2026-01-01',
        'end_date' => '2026-01-07',
    ]);

    $response->assertUnauthorized();
});

function createUser(): mixed
{
    return new class
    {
        public string $id = 'user-uuid-1234';
    };
}
