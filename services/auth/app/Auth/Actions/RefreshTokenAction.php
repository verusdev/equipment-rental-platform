<?php

declare(strict_types=1);

namespace App\Auth\Actions;

use App\Auth\DTO\AuthResponseDTO;
use App\Jwt\JwtProvider;
use App\Models\User;
use Lcobucci\JWT\Token;

final readonly class RefreshTokenAction
{
    public function __construct(
        private JwtProvider $jwtProvider,
    ) {}

    public function execute(string $refreshToken): AuthResponseDTO
    {
        $token = $this->jwtProvider->parse($refreshToken);

        if (! $this->isRefreshToken($token)) {
            abort(401, 'Invalid token type');
        }

        $userId = $this->jwtProvider->getSubject($token);

        /** @var User|null $user */
        $user = User::with('roles')->find($userId);

        if ($user === null) {
            abort(401, 'User not found');
        }

        $roles = $user->roles->pluck('name')->toArray();

        $newAccessToken = $this->jwtProvider->generateAccessToken(
            userId: $user->id,
            role: $roles[0] ?? 'user',
        );

        $newRefreshToken = $this->jwtProvider->generateRefreshToken($user->id);

        return new AuthResponseDTO(
            accessToken: $newAccessToken,
            refreshToken: $newRefreshToken,
        );
    }

    private function isRefreshToken(Token $token): bool
    {
        return $token->claims()->get('type', '') === 'refresh';
    }
}
