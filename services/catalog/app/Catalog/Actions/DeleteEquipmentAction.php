<?php

declare(strict_types=1);

namespace App\Catalog\Actions;

use App\Models\Equipment;
use Illuminate\Support\Facades\Cache;

final readonly class DeleteEquipmentAction
{
    private const string CACHE_TAG = 'catalog_equipment';

    public function execute(Equipment $equipment): void
    {
        $equipment->delete();

        Cache::tags([self::CACHE_TAG])->flush();
    }
}
