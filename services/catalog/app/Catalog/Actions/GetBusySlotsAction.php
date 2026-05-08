<?php

declare(strict_types=1);

namespace App\Catalog\Actions;

final readonly class GetBusySlotsAction
{
    /**
     * @return array<int, array{start: string, end: string}>
     */
    public function execute(string $equipmentId): array
    {
        return [];
    }
}
