<?php

declare(strict_types=1);

namespace App\Auth\Actions;

use App\Auth\DTO\UserResponseDTO;
use App\Models\User;

final readonly class GetMeAction
{
    public function execute(string $userId): UserResponseDTO
    {
        /** @var User|null $user */
        $user = User::with('roles')->find($userId);

        if ($user === null) {
            abort(401, 'User not found');
        }

        return new UserResponseDTO(
            id: $user->id,
            email: $user->email,
            firstName: $user->first_name,
            lastName: $user->last_name,
            phone: $user->phone,
            roles: $user->roles->pluck('name')->toArray(),
        );
    }
}
