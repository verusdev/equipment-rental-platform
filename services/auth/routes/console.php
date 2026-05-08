<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

Artisan::command('auth:seed-roles', static function (): void {
    app(\App\Auth\Actions\SeedRolesAction::class)->execute();
    $this->info('Roles seeded.');
})->purpose('Seed default roles');
