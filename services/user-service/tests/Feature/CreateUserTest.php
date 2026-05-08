<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Users\Actions\CreateUserAction;
use App\Users\DTO\CreateUserDTO;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Platform\Shared\Events\EventPublisher;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->mock(EventPublisher::class);
});

it('creates a user and returns response', function (): void {
    $dto = new CreateUserDTO(
        email: 'test@example.com',
        password: 'password123',
        firstName: 'John',
        lastName: 'Doe',
    );

    $action = app(CreateUserAction::class);
    $result = $action->execute($dto);

    expect($result->email)->toBe('test@example.com')
        ->and($result->firstName)->toBe('John')
        ->and($result->lastName)->toBe('Doe')
        ->and($result->status)->toBe('active')
        ->and($result->id)->toBeAUuid();
});

it('publishes UserCreatedEvent after creation', function (): void {
    $dto = new CreateUserDTO(
        email: 'event@example.com',
        password: 'password123',
        firstName: 'Event',
        lastName: 'Test',
    );

    $publisher = \Mockery::mock(EventPublisher::class);
    $publisher->shouldReceive('publish')
        ->once()
        ->withArgs(fn ($event): bool => $event->eventName() === 'user.created');

    app()->instance(EventPublisher::class, $publisher);

    $action = app(CreateUserAction::class);
    $action->execute($dto);
});
