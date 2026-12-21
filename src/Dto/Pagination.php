<?php

declare(strict_types=1);

namespace Nektria\Dto;

use Nektria\Exception\NektriaException;

readonly class Pagination
{
    /**
     * @param int<1, max> $page
     * @param int<1, max> $maxResults
     */
    public function __construct(
        public int $page,
        public int $maxResults,
    ) {}

    public function isFistPage(): bool
    {
        return $this->page === 1;
    }

    public function next(): self
    {
        return new self($this->page + 1, $this->maxResults);
    }

    public function previous(): self
    {
        if ($this->page === 1) {
            throw new NektriaException('You are already on first page');
        }

        return new self($this->page - 1, $this->maxResults);
    }
}
