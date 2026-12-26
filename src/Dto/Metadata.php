<?php

declare(strict_types=1);

namespace Nektria\Dto;

use Nektria\Document\Document;
use Nektria\Service\ContextService;

/**
 * @extends Document<nmap<mixed>>
 */
readonly class Metadata extends Document
{
    /** @var nmap<mixed> */
    private array $data;

    /**
     * @param nmap<mixed> $data
     */
    final public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    public function data(?ContextService $context): array
    {
        return $this->data;
    }

    public function getField(string $field): mixed
    {
        return $this->data[$field] ?? null;
    }

    public function merge(?self $metadata): static
    {
        return $this->mergeData($metadata?->data(null));
    }

    /**
     * @param nmap<mixed>|null $data
     */
    public function mergeData(?array $data): static
    {
        if ($data === null) {
            return $this;
        }

        $newMetadata = [...$this->data];
        foreach ($data as $key => $value) {
            $newMetadata[$key] = $value;
        }

        return new static($newMetadata);
    }

    /** @param non-empty-string $field */
    public function updateField(string $field, mixed $value): static
    {
        if ($this->getField($field) === $value) {
            return $this;
        }

        $data = [...$this->data];
        $data[$field] = $value;

        return new static($data);
    }
}
