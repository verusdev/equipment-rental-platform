<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Auth\Actions\SeedRolesAction;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        (new SeedRolesAction())->execute();
    }
}
