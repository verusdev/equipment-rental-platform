<?php

declare(strict_types=1);

namespace App\Users\DTO;

use Platform\Shared\DTO\AbstractDTO;

final readonly class CreateUserDTO extends AbstractDTO
{
    public function __construct(
        public string $email,
        public string $password,
        public string $firstName,
        public string $lastName,
        public ?string $phone = null,
    ) {}
}
