<?php

declare(strict_types=1);

namespace Nektria\Document;

use Nektria\Exception\NektriaException;
use Nektria\Service\ContextService;

/**
 * @template-covariant TData of array<mixed> = array<mixed>
 */
readonly abstract class Document
{
    protected mixed $cache;

    public function __construct()
    {
        // Esto es necesario, o deserialzar redis peta
        $this->cache = null;
    }

    public function __toString(): string
    {
        if (property_exists($this, 'id')) {
            return (string) $this->id;
        }

        $clss = $this::class;

        throw new NektriaException("Document {$clss} does not have an id attribute");
    }

    /**
     * @return TData
     */
    abstract public function data(?ContextService $context): array;

    /**
     * Reads from data(null), which can include fields hidden in public responses.
     *
     * @template TField of string
     * @param TField $field
     * @return (TField is key-of<TData> ? TData[TField] : value-of<TData>)|null
     */
    public function value(string $field): mixed
    {
        return $this->data(null)[$field] ?? null;
    }
}
