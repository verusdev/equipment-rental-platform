<?php

declare(strict_types=1);

namespace App\Auth\Actions;

use App\Auth\DTO\AuthResponseDTO;
use App\Auth\DTO\RegisterDTO;
use App\Auth\DTO\UserResponseDTO;
use App\Jwt\JwtProvider;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final readonly class RegisterUserAction
{
    public function __construct(
        private JwtProvider $jwtProvider,
    ) {}

    public function execute(RegisterDTO $dto): array
    {
        $result = DB::transaction(function () use ($dto): array {
            $user = User::create([
                'email' => $dto->email,
                'password_hash' => Hash::make($dto->password),
                'first_name' => $dto->firstName,
                'last_name' => $dto->lastName,
                'phone' => $dto->phone,
            ]);

            /** @var Role $userRole */
            $userRole = Role::firstOrCreate(['name' => 'user']);

            $user->roles()->attach($userRole->id);

            $accessToken = $this->jwtProvider->generateAccessToken(
                userId: $user->id,
                role: 'user',
            );

            $refreshToken = $this->jwtProvider->generateRefreshToken($user->id);

            return [
                'user' => $this->toResponseDTO($user, ['user']),
                'tokens' => new AuthResponseDTO(
                    accessToken: $accessToken,
                    refreshToken: $refreshToken,
                ),
            ];
        });

        return $result;
    }

    /**
     * @param string[] $roles
     */
    private function toResponseDTO(User $user, array $roles): UserResponseDTO
    {
        return new UserResponseDTO(
            id: $user->id,
            email: $user->email,
            firstName: $user->first_name,
            lastName: $user->last_name,
            phone: $user->phone,
            roles: $roles,
        );
    }
}
