<?php

declare(strict_types=1);

namespace Nektria\Service;

use Nektria\Infrastructure\SharedUserV2Cache;

/**
 * Local builds have an empty hash and version. Older clients also allow empty strings in other fields.
 *
 * @phpstan-type Page<T> array{
 *     list: nlist<T>,
 *     info: array{
 *         page: positive-int,
 *         pageSize: positive-int,
 *         totalItems: non-negative-int,
 *         totalPages: non-negative-int,
 *     },
 * }
 *
 * @phpstan-type Version array{
 *     builtAt?: string,
 *     createdAt?: string,
 *     env?: non-empty-string,
 *     hash: string,
 *     migration: non-empty-string|null,
 *     php?: non-empty-string,
 *     project: non-empty-string,
 *     type: string,
 *     version: non-empty-string,
 * }
 */
readonly abstract class NektriaClient extends AbstractService
{
    public function __construct(
        protected SharedUserV2Cache $sharedUserCache,
        private string $app,
    ) {
        parent::__construct();
    }

    /**
     * @return Version
     */
    public function getProjectVersion(): array
    {
        return $this->requestClient()->get(
            "{$this->getHost()}/version",
            data: ['php' => true],
            headers: $this->getHeaders(),
        )->json();
    }

    /**
     * @return nmap<string>
     */
    protected function getHeaders(bool $forceSync = false): array
    {
        $context = $this->contextService();
        $tenantId = $context->getExtra('tenantId') ?? 'none';
        $apiKey =
            $this->sharedUserCache->read("SYSTEM_{$tenantId}")->apiKey ??
            $this->sharedUserCache->read("ADMIN_{$tenantId}")->apiKey ??
            'none';

        $headers = [
            'Accept' => 'application/json',
            'Content-type' => 'application/json',
            'Connection' => 'keep-alive',
            'User-Agent' => 'PostmanRuntime/2.21.0',
            'Cache-Control' => 'no-cache',
            'Accept-Language' => 'es-ES',
            'Rate-Limit-Bypass' => 'true',
            'X-Api-Id' => $apiKey,
            'X-Nektria-App' => $this->app,
            'X-Trace' => $context->traceId(),
            'X-Origin' => $context->project(),
        ];

        if ($forceSync) {
            $headers['X-Sync'] = '1';
        }

        return $headers;
    }

    abstract protected function getHost(): ?string;
}
