<?php

declare(strict_types=1);

namespace App\Users\Actions;

use App\Models\User;
use App\Users\DTO\CreateUserDTO;
use App\Users\DTO\UserResponseDTO;
use App\Users\Events\UserCreatedEvent;
use Platform\Shared\Events\EventPublisher;

final readonly class CreateUserAction
{
    public function __construct(
        private EventPublisher $eventPublisher,
    ) {}

    public function execute(CreateUserDTO $dto): UserResponseDTO
    {
        $user = User::create([
            'email' => $dto->email,
            'password_hash' => $dto->password,
            'first_name' => $dto->firstName,
            'last_name' => $dto->lastName,
            'phone' => $dto->phone,
            'status' => 'active',
        ]);

        $this->eventPublisher->publish(
            new UserCreatedEvent(
                aggregateId: $user->id,
                email: $user->email,
                firstName: $user->first_name,
                lastName: $user->last_name,
            ),
        );

        return $this->toResponse($user);
    }

    private function toResponse(User $user): UserResponseDTO
    {
        return new UserResponseDTO(
            id: (string) $user->id,
            email: $user->email,
            firstName: $user->first_name,
            lastName: $user->last_name,
            phone: $user->phone,
            status: $user->status,
            createdAt: $user->created_at->toIso8601String(),
        );
    }
}
