<?php

declare(strict_types=1);

namespace App\Users\Actions;

use App\Models\User;
use App\Users\DTO\LoginDTO;
use Illuminate\Support\Facades\Hash;

final readonly class AuthenticateUserAction
{
    public function execute(LoginDTO $dto): string
    {
        /** @var User|null $user */
        $user = User::where('email', $dto->email)->first();

        if ($user === null) {
            abort(401, 'Invalid credentials');
        }

        if (! Hash::check($dto->password, $user->password_hash)) {
            abort(401, 'Invalid credentials');
        }

        return $user->createToken('auth-token')->plainTextToken;
    }
}
