<?php

declare(strict_types=1);

namespace Nektria\Infrastructure;

use Nektria\Document\Tenant;
use Nektria\Dto\TenantMetadata;

/**
 * @phpstan-type TenantMetadataArray mixed
 *
 * @extends SharedRedisCache<array{
 *     aiAssistantId: string|null,
 *     id: uuid,
 *     name: non-empty-string,
 *     metadata: TenantMetadataArray,
 *     timezone: non-empty-string|null,
 *     alias: non-empty-string|null,
 *     countryCode: string<2, 2>|null,
 * }>
 */
class SharedTenantCache extends SharedRedisCache
{
    /**
     * @param non-empty-string $key
     */
    public function read(string $key): ?Tenant
    {
        $data = $this->getItem($key);
        if ($data === null) {
            return null;
        }

        return new Tenant(
            id: $data['id'],
            name: $data['name'],
            metadata: new TenantMetadata($data['metadata']),
            aiAssistantId: $data['aiAssistantId'],
            timezone: $data['timezone'] ?? 'Europe/Madrid',
            alias: $data['alias'] ?? '-',
            countryCode: $data['countryCode'] ?? 'ES',
        );
    }

    public function save(Tenant $tenant): void
    {
        $this->setItem(
            $tenant->id,
            [
                'aiAssistantId' => $tenant->aiAssistantId,
                'id' => $tenant->id,
                'name' => $tenant->name,
                'metadata' => $tenant->metadata->data(null),
                'timezone' => $tenant->timezone,
                'alias' => $tenant->alias,
                'countryCode' => $tenant->countryCode,
            ],
            1209600,
        );
    }
}
