<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', static function (): void {
    echo Inspiring::quote();
})->purpose('Display an inspiring quote')->hourly();
