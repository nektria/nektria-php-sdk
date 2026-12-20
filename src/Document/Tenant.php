<?php

declare(strict_types=1);

namespace Nektria\Document;

use Nektria\Dto\TenantMetadata;
use Nektria\Service\ContextService;

readonly class Tenant extends Document
{
    /**
     * @param uuid $id
     * @param non-empty-string $name
     * @param non-empty-string $timezone
     * @param non-empty-string $alias
     * @param string<2, 2> $countryCode
     */
    public function __construct(
        public string $id,
        public string $name,
        public TenantMetadata $metadata,
        public ?string $aiAssistantId,
        public string $timezone,
        public string $alias,
        public string $countryCode,
    ) {
        parent::__construct();
    }

    protected function transformToArray(?ContextService $context): array
    {
        if ($context?->context() === ContextService::ADMIN) {
            return [
                'aiAssistantId' => $this->aiAssistantId,
                'id' => $this->id,
                'name' => $this->name,
                'metadata' => $this->metadata->transformToArray($context),
                'timezone' => $this->timezone,
                'alias' => $this->alias,
                'countryCode' => $this->countryCode,
            ];
        }

        if ($context?->isPublic() === true) {
            return [
                'id' => $this->id,
                'name' => $this->name,
                'availableTags' => $this->metadata->availableTags(),
                'timezone' => $this->timezone,
            ];
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'metadata' => $this->metadata->transformToArray($context),
            'timezone' => $this->timezone,
            'alias' => $this->alias,
            'countryCode' => $this->countryCode,
        ];
    }
}
