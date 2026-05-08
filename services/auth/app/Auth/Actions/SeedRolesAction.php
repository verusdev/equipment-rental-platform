<?php

declare(strict_types=1);

namespace App\Auth\Actions;

use App\Auth\DTO\RegisterDTO;
use App\Models\Role;

final readonly class SeedRolesAction
{
    public function execute(): void
    {
        Role::firstOrCreate(['name' => 'user']);
        Role::firstOrCreate(['name' => 'admin']);
    }
}
