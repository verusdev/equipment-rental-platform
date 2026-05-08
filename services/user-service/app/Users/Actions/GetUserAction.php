<?php

declare(strict_types=1);

namespace App\Users\Actions;

use App\Models\User;
use App\Users\DTO\UserResponseDTO;

final readonly class GetUserAction
{
    public function execute(string $userId): UserResponseDTO
    {
        /** @var User|null $user */
        $user = User::find($userId);

        if ($user === null) {
            abort(404, 'User not found');
        }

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
