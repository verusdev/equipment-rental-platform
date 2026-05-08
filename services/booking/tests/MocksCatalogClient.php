<?php

declare(strict_types=1);

namespace Tests;

use App\Catalog\CatalogClient;
use App\Bookings\DTO\CatalogEquipmentDTO;

trait MocksCatalogClient
{
    protected function mockCatalogClient(float $price, string $status): void
    {
        $dto = new CatalogEquipmentDTO(
            id: 'eq-1',
            pricePerHour: $price,
            status: $status,
        );

        $mock = $this->mock(CatalogClient::class);
        $mock->shouldReceive('getEquipment')
            ->andReturnUsing(function (string $id) use ($dto): CatalogEquipmentDTO {
                return new CatalogEquipmentDTO(
                    id: $id,
                    pricePerHour: $dto->pricePerHour,
                    status: $dto->status,
                );
            });
    }

    protected function mockCatalogClientUnavailable(): void
    {
        $mock = $this->mock(CatalogClient::class);
        $mock->shouldReceive('getEquipment')
            ->andReturnUsing(function (string $id): CatalogEquipmentDTO {
                return new CatalogEquipmentDTO(
                    id: $id,
                    pricePerHour: 0.0,
                    status: 'unknown',
                );
            });
    }
}
