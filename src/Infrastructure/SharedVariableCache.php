<?php

declare(strict_types=1);

namespace Nektria\Infrastructure;

/**
 * @extends SharedRedisCache<scalar>
 */
class SharedVariableCache extends SharedRedisCache
{
    public const string DEFAULT = '1';

    public function __construct(
        string $redisDsn,
        string $env,
    ) {
        $redisDsn = str_replace('/0', '/1', $redisDsn);
        parent::__construct($redisDsn, $env);
    }

    /**
     * @param non-empty-string $key
     */
    public function deleteKey(string $key): void
    {
        $this->removeItem($key);
    }

    /**
     * @param non-empty-string $key
     */
    public function executeIfNotExists(string $key, callable $callback, int $lifetime = 300): void
    {
        if ($this->hasKey($key)) {
            return;
        }

        $this->saveKey($key, $lifetime);
        $callback();
    }

    /**
     * @param non-empty-string $key
     */
    public function hasKey(string $key): bool
    {
        $value = $this->getItem($key);

        return $value !== null;
    }

    /**
     * @param non-empty-string $key
     */
    public function readInt(string $key, int $default = 0): int
    {
        return (int) ($this->getItem($key) ?? $default);
    }

    /**
     * @param non-empty-string $key
     */
    public function readString(string $key, string $default = ''): string
    {
        return (string) ($this->getItem($key) ?? $default);
    }

    /**
     * @param non-empty-string $key
     */
    public function refreshKey(string $key, int $lifetime = 300): bool
    {
        $exists = !$this->hasKey($key);
        $value = $this->getItem($key) ?? self::DEFAULT;
        $this->setItem($key, $value, $lifetime);

        return $exists;
    }

    /**
     * @param non-empty-string $key
     */
    public function saveInt(string $key, int $value, int $ttl = 300): void
    {
        $this->setItem($key, $value, $ttl);
    }

    /**
     * @param non-empty-string $key
     */
    public function saveKey(string $key, int $lifetime = 300): void
    {
        $this->setItem($key, self::DEFAULT, $lifetime);
    }

    /**
     * @param non-empty-string $key
     */
    public function saveString(string $key, string $value, int $ttl = 300): void
    {
        $this->setItem($key, $value, $ttl);
    }
}
