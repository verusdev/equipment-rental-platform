<?php

declare(strict_types=1);

namespace Platform\Shared\Idempotency;

use Illuminate\Contracts\Cache\Repository as CacheRepository;

readonly class IdempotencyGuard
{
    private const string KEY_PREFIX = 'idempotency:';

    private const int TTL_SECONDS = 86400;

    public function __construct(
        private CacheRepository $cache,
    ) {}

    /**
     * Returns true if this is the first time this key is seen.
     * Returns false if the operation has already been processed.
     */
    public function try(string $key, ?\Closure $callback = null): bool
    {
        $cacheKey = self::KEY_PREFIX . hash('sha256', $key);

        $acquired = $this->cache->add($cacheKey, true, self::TTL_SECONDS);

        if ($acquired && $callback !== null) {
            $callback();
        }

        return $acquired;
    }
}
