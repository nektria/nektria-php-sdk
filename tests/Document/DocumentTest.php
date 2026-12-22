<?php

declare(strict_types=1);

namespace Nektria\Tests\Document;

use Nektria\Document\ArrayDocument;
use Nektria\Document\Document;
use Nektria\Document\DocumentCollection;
use Nektria\Document\NewDocumentCollection;
use Nektria\Document\PaginatedDocumentCollection;
use Nektria\Service\ContextService;
use PHPUnit\Framework\TestCase;

final class DocumentTest extends TestCase
{
    public function testValuePreservesFieldValuesAndReturnsNullForMissingFields(): void
    {
        $fields = ['active' => false, 'count' => 0, 'name' => '', 'tags' => ['a'], 'deletedAt' => null];
        $document = new ArrayDocument($fields);

        foreach ($fields as $field => $value) {
            self::assertSame($value, $document->value($field));
        }

        self::assertNull($document->value('missing'));
    }

    public function testCollectionsUseDocumentFieldsForGroupingAndIndexing(): void
    {
        $item = new ArrayDocument(['code' => 'foo']);
        $missing = new ArrayDocument([]);
        $items = [$item, $missing];

        foreach ([new DocumentCollection($items), new NewDocumentCollection($items)] as $collection) {
            $groups = $collection->classify('code');

            self::assertSame(['foo' => $item, 'null' => $missing], $collection->mapify('code'));
            self::assertSame([$item], $groups['foo']->list());
            self::assertSame([$missing], $groups['null']->list());
        }
    }

    public function testDataPropagatesContextAndValueUsesTheDefaultRepresentation(): void
    {
        $document = new readonly class extends Document {
            /** @return array{context: string} */
            public function data(?ContextService $context): array
            {
                return ['context' => $context?->context() ?? 'default'];
            }
        };
        $context = self::createStub(ContextService::class);
        $context->method('context')->willReturn(ContextService::PUBLIC);
        $collection = new DocumentCollection([$document]);
        $items = NewDocumentCollection::fromOldDocumentCollection($collection);
        $page = new PaginatedDocumentCollection($items, 1, 10, 1);

        self::assertSame([['context' => ContextService::PUBLIC]], $collection->data($context));
        self::assertSame([
            'list' => [['context' => ContextService::PUBLIC]],
            'info' => ['page' => 1, 'pageSize' => 10, 'totalItems' => 1, 'totalPages' => 1],
        ], $page->data($context));
        self::assertSame('default', $document->value('context'));
        self::assertSame([['context' => 'default']], $page->value('list'));
    }
}
