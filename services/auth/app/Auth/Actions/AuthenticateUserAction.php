<?php

declare(strict_types=1);

namespace App\Auth\Actions;

use App\Auth\DTO\AuthResponseDTO;
use App\Auth\DTO\LoginDTO;
use App\Auth\DTO\UserResponseDTO;
use App\Jwt\JwtProvider;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

final readonly class AuthenticateUserAction
{
    public function __construct(
        private JwtProvider $jwtProvider,
    ) {}

    public function execute(LoginDTO $dto): array
    {
        /** @var User|null $user */
        $user = User::with('roles')->where('email', $dto->email)->first();

        if ($user === null) {
            abort(401, 'Invalid credentials');
        }

        if (! Hash::check($dto->password, $user->password_hash)) {
            abort(401, 'Invalid credentials');
        }

        $roles = $user->roles->pluck('name')->toArray();

        $accessToken = $this->jwtProvider->generateAccessToken(
            userId: $user->id,
            role: $roles[0] ?? 'user',
        );

        $refreshToken = $this->jwtProvider->generateRefreshToken($user->id);

        return [
            'user' => $this->toResponseDTO($user, $roles),
            'tokens' => new AuthResponseDTO(
                accessToken: $accessToken,
                refreshToken: $refreshToken,
            ),
        ];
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
