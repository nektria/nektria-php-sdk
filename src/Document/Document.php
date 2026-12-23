<?php

declare(strict_types=1);

namespace Nektria\Document;

use Nektria\Exception\NektriaException;
use Nektria\Service\ContextService;

use function deepclone_hydrate;

/**
 * @template-covariant TData of array<mixed> = array<mixed>
 */
readonly abstract class Document
{
    public function __toString(): string
    {
        if (property_exists($this, 'id')) {
            return (string) $this->id;
        }

        $clss = $this::class;

        throw new NektriaException("Document {$clss} does not have an id attribute");
    }

    /**
     * @param array<mixed> $data
     */
    public function __unserialize(array $data): void
    {
        unset(
            $data["\0" . self::class . "\0cache"],
            $data["\0*\0cache"],
        );

        deepclone_hydrate($this, $data);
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
