<?php

declare(strict_types=1);

namespace Nektria\Document;

use Nektria\Service\ContextService;

/**
 * @template T of Document
 */
readonly class PaginatedDocumentCollection extends Document
{
    /**
     * @param positive-int $page
     * @param non-negative-int $pageSize
     * @param non-negative-int $totalItems
     * @param NewDocumentCollection<T> $items
     */
    public function __construct(
        public NewDocumentCollection $items,
        public int $page,
        public int $pageSize,
        public int $totalItems,
    ) {
        parent::__construct();
    }

    public function data(?ContextService $context): array
    {
        $data = $this->items->data($context);
        $data['info'] = [
            'page' => $this->page,
            'pageSize' => $this->pageSize,
            'totalItems' => $this->totalItems,
            'totalPages' => (int) ceil($this->totalItems / $this->pageSize),
        ];

        return $data;
    }

    public function isFirstPage(): bool
    {
        return $this->page === 1;
    }

    public function isLastPage(): bool
    {
        return $this->page * $this->pageSize >= $this->totalItems;
    }
}
