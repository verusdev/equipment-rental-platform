<?php

declare(strict_types=1);

namespace App\Catalog;

use App\Bookings\DTO\CatalogEquipmentDTO;
use Illuminate\Support\Facades\Cache;

final readonly class CatalogClient
{
    private const int TIMEOUT_SECONDS = 5;

    private const int CACHE_TTL = 300;

    public function __construct(
        private string $catalogUrl,
        private \Psr\Http\Client\ClientInterface $httpClient,
        private \Psr\Http\Message\RequestFactoryInterface $requestFactory,
    ) {}

    public function getEquipment(string $equipmentId): CatalogEquipmentDTO
    {
        $cacheKey = "catalog:equipment:{$equipmentId}";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($equipmentId): CatalogEquipmentDTO {
            $request = $this->requestFactory->createRequest(
                'GET',
                rtrim($this->catalogUrl, '/') . '/api/equipment/' . $equipmentId,
            );

            try {
                $response = $this->httpClient->sendRequest($request);
            } catch (\Throwable) {
                return $this->fallbackPrice($equipmentId);
            }

            if ($response->getStatusCode() !== 200) {
                return $this->fallbackPrice($equipmentId);
            }

            $data = json_decode($response->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);

            return new CatalogEquipmentDTO(
                id: $equipmentId,
                pricePerHour: (float) $data['price_per_hour'],
                status: $data['status'],
            );
        });
    }

    private function fallbackPrice(string $equipmentId): CatalogEquipmentDTO
    {
        return new CatalogEquipmentDTO(
            id: $equipmentId,
            pricePerHour: 0.0,
            status: 'unknown',
        );
    }
}
