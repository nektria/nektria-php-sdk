<?php

declare(strict_types=1);

namespace Nektria\Service;

use Nektria\Infrastructure\SharedVariableCache;
use Nektria\Util\StringUtil;
use Symfony\Component\DependencyInjection\ContainerInterface;

class ContextService
{
    public const string ADMIN = 'admin';

    public const string COMMON = 'common';

    public const string DEV = 'dev';

    public const string INTERNAL = 'internal';

    public const string PRIVATE = 'private';

    public const string PROD = 'prod';

    public const string PUBLIC = 'public';

    public const string PUBLIC_V2 = 'public_v2';

    public const string QA = 'qa';

    public const string STAGING = 'staging';

    public const string SYSTEM = 'system';

    public const string TEST = 'test';

    /** @var non-empty-string */
    public private(set) string $apiVersion = '-';

    /** @var non-empty-string */
    public private(set) string $context;

    public static ?ContextService $dummyCS;

    /**
     * @var nmap<non-empty-string>
     */
    public private(set) array $extras;

    public private(set) bool $forceSync;

    /** @var uuid */
    public private(set) string $traceId;

    /** @param non-empty-string $project */
    public function __construct(
        private readonly SharedVariableCache $sharedVariableCache,
        public readonly string $env,
        public readonly string $project,
    ) {
        $this->context = self::COMMON;
        $this->traceId = StringUtil::uuid4();
        $this->forceSync = false;
        $this->extras = [];
    }

    /**
     * @param non-empty-string $key
     * @param non-empty-string|null $value
     */
    public function addExtra(string $key, ?string $value): void
    {
        if ($value === null) {
            unset($this->extras[$key]);
        } else {
            $this->extras[$key] = $value;
        }
    }

    public function debugMode(?string $project = null, bool $ignoreLocalEnvironment = false): bool
    {
        $project ??= $this->project;

        if ($ignoreLocalEnvironment) {
            return
                $this->traceId === '00000000-0000-4000-8000-000000000000'
                || $this->sharedVariableCache->hasKey("debug_bbf6c8f_{$project}");
        }

        return
            $this->isLocalEnvironment()
            || $this->traceId === '00000000-0000-4000-8000-000000000000'
            || $this->sharedVariableCache->hasKey("debug_bbf6c8f_{$project}");
    }

    /**
     * @param nlist<non-empty-string> $projects
     * @return nmap<bool>
     */
    public function debugModes(array $projects): array
    {
        $data = [];
        foreach ($projects as $project) {
            $data[$project] = $this->debugMode(
                project: $project,
                ignoreLocalEnvironment: true,
            );
        }

        return $data;
    }

    public function getExtra(string $key): ?string
    {
        return $this->extras[$key] ?? null;
    }

    public static function internal(): self
    {
        self::$dummyCS ??= new self(new SharedVariableCache('', ''), self::INTERNAL, 'dummy');
        self::$dummyCS->setContext(self::INTERNAL);

        return self::$dummyCS;
    }

    public function isDev(): bool
    {
        return $this->env === self::DEV;
    }

    public function isLocalEnvironment(): bool
    {
        return $this->env === self::DEV;
    }

    public function isPlayEnvironment(): bool
    {
        return $this->isDev() || $this->isTest() || $this->isQA();
    }

    public function isPrivate(): bool
    {
        return $this->context === self::PRIVATE;
    }

    public function isProd(): bool
    {
        return $this->env === self::PROD;
    }

    public function isPublic(): bool
    {
        return $this->context === self::PUBLIC || $this->context === self::PUBLIC_V2;
    }

    public function isQA(): bool
    {
        return $this->env === self::QA;
    }

    public function isRealEnvironment(): bool
    {
        return $this->isStaging() || $this->isProd();
    }

    public function isStaging(): bool
    {
        return $this->env === self::STAGING;
    }

    public function isTest(): bool
    {
        return $this->env === self::TEST;
    }

    /**
     * @param 'v1'|'v2'|'bo'|'admin'|'private'|'console'|'queue' $apiVersion
     */
    public function setApiVersion(string $apiVersion): void
    {
        $this->apiVersion = $apiVersion;
    }

    public function setContainer(ContainerInterface $container): void {}

    /**
     * @param non-empty-string $context
     */
    public function setContext(string $context): void
    {
        $this->context = $context;
    }

    /**
     * @param nlist<string> $projects
     */
    public function setDebugMode(bool $enable, array $projects, int $ttl): void
    {
        foreach ($projects as $project) {
            $key = "debug_bbf6c8f_{$project}";
            if ($enable) {
                $this->sharedVariableCache->saveKey($key, $ttl);
            } else {
                $this->sharedVariableCache->deleteKey($key);
            }
        }
    }

    public function setForceSync(bool $forceSync): void
    {
        $this->forceSync = $forceSync;
    }

    /**
     * @param uuid $traceId
     */
    public function setTraceId(string $traceId): void
    {
        $this->traceId = $traceId;
    }
}
