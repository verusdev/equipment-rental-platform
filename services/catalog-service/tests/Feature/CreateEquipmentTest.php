<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Equipment\Actions\CreateEquipmentAction;
use App\Equipment\DTO\CreateEquipmentDTO;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Platform\Shared\Events\EventPublisher;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->mock(EventPublisher::class);
});

it('creates equipment and returns response', function (): void {
    $dto = new CreateEquipmentDTO(
        name: 'Power Drill',
        description: 'Heavy duty power drill',
        categoryId: '550e8400-e29b-41d4-a716-446655440000',
        pricePerDay: 25.50,
        currency: 'USD',
        status: 'active',
    );

    $action = app(CreateEquipmentAction::class);
    $result = $action->execute($dto);

    expect($result->name)->toBe('Power Drill')
        ->and($result->description)->toBe('Heavy duty power drill')
        ->and($result->categoryId)->toBe('550e8400-e29b-41d4-a716-446655440000')
        ->and($result->pricePerDay)->toBe(25.50)
        ->and($result->currency)->toBe('USD')
        ->and($result->status)->toBe('active');
});

it('publishes EquipmentCreatedEvent after creation', function (): void {
    $dto = new CreateEquipmentDTO(
        name: 'Circular Saw',
        description: null,
        categoryId: '550e8400-e29b-41d4-a716-446655440001',
        pricePerDay: 35.00,
        currency: 'EUR',
        status: 'draft',
    );

    $publisher = \Mockery::mock(EventPublisher::class);
    $publisher->shouldReceive('publish')
        ->once()
        ->withArgs(fn ($event): bool => $event->eventName() === 'equipment.created');

    app()->instance(EventPublisher::class, $publisher);

    $action = app(CreateEquipmentAction::class);
    $action->execute($dto);
});
