<?php

declare(strict_types=1);

namespace App\Auth\DTO;

final readonly class RegisterDTO
{
    public function __construct(
        public string $email,
        public string $password,
        public string $firstName,
        public string $lastName,
        public ?string $phone = null,
    ) {}
}
