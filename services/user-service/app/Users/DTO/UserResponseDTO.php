<?php

declare(strict_types=1);

namespace App\Users\DTO;

use Platform\Shared\DTO\AbstractDTO;

final readonly class UserResponseDTO extends AbstractDTO
{
    public function __construct(
        public string $id,
        public string $email,
        public string $firstName,
        public string $lastName,
        public ?string $phone,
        public string $status,
        public string $createdAt,
    ) {}
}
