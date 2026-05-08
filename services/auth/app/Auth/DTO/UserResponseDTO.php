<?php

declare(strict_types=1);

namespace App\Auth\DTO;

final readonly class UserResponseDTO
{
    public function __construct(
        public string $id,
        public string $email,
        public string $firstName,
        public string $lastName,
        public ?string $phone,
        /** @var string[] */
        public array $roles,
    ) {}

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'phone' => $this->phone,
            'roles' => $this->roles,
        ];
    }
}
