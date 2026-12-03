<?php

namespace App\Cache;

use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Кэш публичного списка комнат для API и главной.
 */
class RoomCache
{
    private const KEY = 'rooms.api.v1';

    private const TTL_SECONDS = 600;

    public function __construct(private readonly CacheInterface $cache)
    {
    }

    /**
     * @param \Closure(): list<array<string, mixed>> $loader
     *
     * @return list<array<string, mixed>>
     */
    public function remember(\Closure $loader): array
    {
        return $this->cache->get(self::KEY, function (ItemInterface $item) use ($loader): array {
            $item->expiresAfter(self::TTL_SECONDS);

            return $loader();
        });
    }

    public function invalidate(): void
    {
        $this->cache->delete(self::KEY);
    }
}
