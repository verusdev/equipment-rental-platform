<?php

declare(strict_types=1);

namespace App\Users\DTO;

use Platform\Shared\DTO\AbstractDTO;

final readonly class LoginDTO extends AbstractDTO
{
    public function __construct(
        public string $email,
        public string $password,
    ) {}
}
