<?php

declare(strict_types=1);

namespace Nektria\Service;

use Nektria\Dto\MutableMetadata;

readonly class ProcessRegistry extends AbstractService
{
    /**
     * @var MutableMetadata<string>
     */
    private MutableMetadata $metadata;

    public function __construct()
    {
        parent::__construct();
        $this->metadata = new MutableMetadata();
    }

    /** @param non-empty-string $key */
    public function addValue(string $key, string | int | float | bool | null $value): void
    {
        $this->metadata->updateField($key, (string) ($value ?? 'undefined'));
    }

    public function clear(): void
    {
        $this->metadata->clear();
    }

    /**
     * @return  MutableMetadata<string>
     */
    public function getMetadata(): MutableMetadata
    {
        return $this->metadata;
    }
}
