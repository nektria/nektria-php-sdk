<?php

declare(strict_types=1);

namespace Nektria\Infrastructure;

use Doctrine\ORM\EntityManagerInterface;
use Nektria\Document\Document;
use Nektria\Document\DocumentCollection;
use Nektria\Document\NewDocumentCollection;
use Nektria\Document\PaginatedDocumentCollection;
use Nektria\Dto\Pagination;
use Nektria\Exception\NektriaException;
use Nektria\Util\StringUtil;
use Nektria\Util\ValidateEach;
use Throwable;

use function count;
use function is_array;

/**
 * @template T of Document
 */
abstract class ReadModel
{
    public const int MAX_RESULTS = 1024;

    private static int $defaultPageSize = 100;

    private EntityManagerInterface $manager;

    public function __construct(EntityManagerInterface $manager)
    {
        $this->manager = $manager;
    }

    /**
     * @param nmap<mixed> $params
     * @return T
     */
    public function buildDocument(array $params): Document
    {
        throw new NektriaException(
            'source() should be implemented in the child class when using getResult(), ' .
            'getResults() or getPaginatedResult().',
        );
    }

    public function manager(): EntityManagerInterface
    {
        return $this->manager;
    }

    /**
     * @param non-negative-int $pageSize
     */
    public static function setDefaultPageSize(int $pageSize): void
    {
        self::$defaultPageSize = $pageSize;
    }

    /**
     * @param nmap<scalar|nlist<string>|null> $params
     * @param nmap<'ASC'|'DESC'> $orderBy
     * @param positive-int|null $limit
     * @return DocumentCollection<T>
     */
    protected function getLegacyResults(
        string $sql,
        array $params = [],
        array $orderBy = [],
        ?int $limit = null,
    ): DocumentCollection {
        $pagination = null;
        if ($limit !== null) {
            $pagination = new Pagination(page: 1, maxResults: $limit);
        }
        $sql = $this->buildSQL($sql, $params, $orderBy, $pagination, false);
        $results = $this->getRawResults($sql, $params);
        $parsed = [];

        foreach ($results as $item) {
            $parsed[] = $this->buildDocument($item);
        }

        return new DocumentCollection($parsed);
    }

    /**
     * @param nmap<scalar|nlist<string>|null> $params
     * @param nmap<'ASC'|'DESC'> $orderBy
     * @param int<1, max>|null $limit
     * @return NewDocumentCollection<T>
     */
    protected function getNewResults(
        string $sql,
        array $params = [],
        array $orderBy = [],
        ?int $limit = null,
    ): NewDocumentCollection {
        $pagination = null;
        if ($limit !== null) {
            $pagination = new Pagination(page: 1, maxResults: $limit);
        }

        $sql = $this->buildSQL($sql, $params, $orderBy, $pagination, false);
        $results = $this->getRawResults($sql, $params);
        $parsed = [];

        foreach ($results as $item) {
            $parsed[] = $this->buildDocument($item);
        }

        return new NewDocumentCollection($parsed);
    }

    /**
     * @param nmap<scalar|nlist<string>|null> $params
     * @param nmap<'ASC'|'DESC'> $orderBy
     * @return PaginatedDocumentCollection<T>
     */
    protected function getPaginatedResults(
        string $sql,
        array $orderBy,
        Pagination $pagination,
        array $params = [],
    ): PaginatedDocumentCollection {
        $page = $pagination->page;
        $limit = $pagination->maxResults;
        $sql = $this->buildSQL($sql, $params, $orderBy, $pagination, true);
        $results = $this->getRawResults($sql, $params);
        $parsed = [];

        foreach ($results as $item) {
            $parsed[] = $this->buildDocument($item);
        }

        return new PaginatedDocumentCollection(
            new NewDocumentCollection($parsed),
            $page,
            $limit,
            max(0, (int) ($results[0]['__total__'] ?? 0)),
        );
    }

    /**
     * @param nmap<scalar|nlist<string>|null> $params
     * @return nmap<mixed>|null
     */
    protected function getRawResult(string $sql, array $params = []): ?array
    {
        try {
            $results = $this->getRawResults($sql, $params);

            return $results[array_key_first($results) ?? ''] ?? null;
        } catch (Throwable $e) {
            throw NektriaException::extend($e);
        }
    }

    /**
     * @param nmap<scalar|nlist<string>|null> $params
     * @return nlist<nmap<mixed>>
     */
    protected function getRawResults(string $sql, array $params = []): array
    {
        $newParams = [];
        foreach ($params as $key => $value) {
            if (is_array($value)) {
                $value = "'" . implode("','", $value) . "'";
                $sql = str_replace(":$key", $value, $sql);
            } else {
                $newParams[$key] = $value;
            }
        }

        /*if (!str_contains($sql, 'LIMIT')) {
            $sql .= ' LIMIT :__limit__';
            $newParams['__limit__'] = self::$defaultPageSize;
        }*/

        try {
            $query = $this->manager->getConnection()->prepare($sql);
            foreach ($newParams as $key => $value) {
                $query->bindValue($key, $value);
            }

            $rows = $query->executeQuery()->fetchAllAssociative();
            ValidateEach::nMap($rows);

            return $rows;
        } catch (Throwable $e) {
            throw NektriaException::extend($e);
        }
    }

    /**
     * @param nmap<scalar|nlist<string>|null> $params
     * @param nmap<'ASC'|'DESC'> $orderBy
     * @return T|null
     */
    protected function getResult(string $sql, array $params = [], array $orderBy = []): ?Document
    {
        $sql = $this->buildSQL($sql, $params, $orderBy, new Pagination(1, 1), false);
        $result = $this->getRawResult($sql, $params);

        if ($result === null) {
            return null;
        }

        return $this->buildDocument($result);
    }

    protected function source(): string
    {
        throw new NektriaException(
            'source() should be implemented in the child class when using getResult(), ' .
            'getResults() or getPaginatedResult().',
        );
    }

    /**
     * @param nmap<scalar|nlist<string>|null> $params
     * @param nmap<'ASC'|'DESC'> $orderBy
     */
    private function buildSQL(
        string $where,
        array &$params,
        array $orderBy,
        ?Pagination $pagination,
        bool $applyPagination,
    ): string {
        $source = $this->source();

        $ob = '';
        if (count($orderBy) > 0) {
            $ob = 'ORDER BY ';
            foreach ($orderBy as $key => $value) {
                $ob .= "{$key} {$value}, ";
            }
            $ob = rtrim($ob, ', ');
        }

        if (str_contains($source, '::QUERY::')) {
            $source = str_replace('::QUERY::', $where, $source);
        } else {
            $source = "{$source} {$where}";
        }

        $l = '';
        $o = '';
        if ($pagination !== null) {
            $limit = $pagination->maxResults;
            $page = $pagination->page;
            $l = 'LIMIT :__limit__';
            $params['__limit__'] = $limit === 9999 ? 9999 : max(1, min(self::MAX_RESULTS, $limit));
            if ($applyPagination) {
                $sources = explode('FROM', $source);
                $source = "{$sources[0]}, COUNT(*) OVER() AS __total__ FROM {$sources[1]}";
            }

            $offset = max(0, ($page - 1) * $limit);
            $o = 'OFFSET :__offset__';
            $params['__offset__'] = $offset;
        } elseif (!str_contains($source, 'LIMIT')) {
            $l = 'LIMIT :__limit__';
            $params['__limit__'] = max(1, min(self::MAX_RESULTS, self::$defaultPageSize));
        }

        return StringUtil::trim("{$source} {$ob} {$l} {$o}");
    }
}
