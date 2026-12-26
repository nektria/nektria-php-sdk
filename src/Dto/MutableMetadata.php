<?php

declare(strict_types=1);

namespace Nektria\Dto;

/**
 * @template T
 */
class MutableMetadata
{
    /** @var nmap<T> */
    private array $data;

    /**
     * @param nmap<T> $data
     */
    final public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    public function clear(): void
    {
        $this->data = [];
    }

    /**
     * @return nmap<T>
     */
    public function data(): array
    {
        return $this->data;
    }

    public function getField(string $field): mixed
    {
        return $this->data[$field] ?? null;
    }

    /**
     * @param MutableMetadata<T> $metadata
     */
    public function merge(self $metadata): void
    {
        $this->mergeData($metadata->data());
    }

    /**
     * @param nmap<T> $data
     */
    public function mergeData(array $data): void
    {
        $this->data = [...$this->data, ...$data];
    }

    /**
     * @param non-empty-string $field
     * @param T $value
     */
    public function updateField(string $field, mixed $value): void
    {
        $this->data[$field] = $value;
    }
}
