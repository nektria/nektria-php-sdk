<?php

declare(strict_types=1);

namespace Nektria\Test;

use Nektria\Document\Tenant;
use Nektria\Document\User;
use Nektria\Dto\LocalClock;
use Nektria\Dto\TenantMetadata;
use Nektria\Exception\InvalidAuthorizationException;
use Nektria\Infrastructure\SharedUserV2Cache;
use Nektria\Service\RoleManager;
use Nektria\Service\SecurityService;
use Override;

readonly class TestSecurityService extends SecurityService
{
    protected Tenant $tenant1;

    protected Tenant $tenant2;

    /** @var array<string, User> */
    protected array $users;

    public function __construct(
        SharedUserV2Cache $sharedUserCache,
    ) {
        parent::__construct($sharedUserCache);

        $this->tenant1 = new Tenant(
            id: TestCase::TENANT_ID,
            name: 'Test',
            metadata: new TenantMetadata([]),
            aiAssistantId: null,
            timezone: 'Europe/Madrid',
            alias: 'test',
            countryCode: 'ES',
        );
        $tenant1 = $this->tenant1;

        $this->tenant2 = new Tenant(
            id: '1aef7923-4b88-4d1f-b7b5-c409d962c60c',
            name: 'Test2',
            metadata: new TenantMetadata([]),
            aiAssistantId: null,
            timezone: 'Europe/Madrid',
            alias: 'test2',
            countryCode: 'ES',
        );
        $tenant2 = $this->tenant2;

        $this->users = [
            'ak1000' => new User(
                id: '09e75ab6-2673-4ce8-a833-5a7cd284f831',
                email: 'admin@nektria.net',
                name: 'Admin',
                warehouses: [],
                apiKey: '1000',
                role: RoleManager::ROLE_ADMIN,
                tenantId: $tenant1->id,
                tenant: $tenant1,
                dniNie: null,
                aiThreadId: null,
            ),
            'ak1001' => new User(
                id: 'cd3f0ff3-b3ce-4620-90ac-b8659a8779b5',
                email: 'user@nektria.net',
                name: 'User',
                warehouses: [],
                apiKey: '1001',
                role: RoleManager::ROLE_USER,
                tenantId: $tenant1->id,
                tenant: $tenant1,
                dniNie: null,
                aiThreadId: null,
            ),
            'ak2000' => new User(
                id: 'd4bd0258-2fe7-4599-9b9f-7c13fec85f69',
                email: '2000@aaa.com',
                name: '2000',
                warehouses: [],
                apiKey: '2000',
                role: RoleManager::ROLE_SYSTEM,
                tenantId: $tenant1->id,
                tenant: $tenant1,
                dniNie: null,
                aiThreadId: null,
            ),
            'ak2001' => new User(
                id: 'ed1154d2-1d10-4ba1-b88e-c787611299aa',
                email: '2001@aaa.com',
                name: '2001',
                warehouses: [],
                apiKey: '2001',
                role: RoleManager::ROLE_API,
                tenantId: $tenant1->id,
                tenant: $tenant1,
                dniNie: null,
                aiThreadId: null,
            ),
            'ak3000' => new User(
                id: 'f37c8deb-403d-4e1f-8f20-bd21f016449b',
                email: 'admin2@nektria.net',
                name: 'Admin2',
                warehouses: [],
                apiKey: '1001',
                role: RoleManager::ROLE_ADMIN,
                tenantId: $tenant2->id,
                tenant: $tenant2,
                dniNie: null,
                aiThreadId: null,
            ),
            'ak3001' => new User(
                id: 'e662ccc1-024e-4e30-8968-685621f072a7',
                email: 'user2@nektria.net',
                name: 'User2',
                warehouses: [],
                apiKey: '1001',
                role: RoleManager::ROLE_USER,
                tenantId: $tenant2->id,
                tenant: $tenant2,
                dniNie: null,
                aiThreadId: null,
            ),
            'ak4000' => new User(
                id: '4166b0f7-bd1a-4f81-aed7-7df972584390',
                email: '20000@aaa.com',
                name: '20000',
                warehouses: [],
                apiKey: '2000',
                role: RoleManager::ROLE_SYSTEM,
                tenantId: $tenant2->id,
                tenant: $tenant2,
                dniNie: null,
                aiThreadId: null,
            ),
            'ak4001' => new User(
                id: 'efd09992-7370-4ebe-a765-ef1806ba7584',
                email: '20001@aaa.com',
                name: '20001',
                warehouses: [],
                apiKey: '2001',
                role: RoleManager::ROLE_API,
                tenantId: $tenant2->id,
                tenant: $tenant2,
                dniNie: null,
                aiThreadId: null,
            ),
        ];
    }

    #[Override]
    public function authenticateApi(string $apiKey): void
    {
        $this->clearAuthentication();

        $this->userContainer->setUser($this->users["ak{$apiKey}"] ?? null);

        if ($this->currentUser() === null) {
            throw new InvalidAuthorizationException();
        }

        $this->contextService()->addExtra('tenantId', $this->currentUser()->tenantId);
        $this->contextService()->addExtra('tenantName', $this->currentUser()->tenant->name);
        $this->contextService()->addExtra('userId', $this->currentUser()->id);
        $this->contextService()->addExtra('role', $this->currentUser()->role);
    }

    #[Override]
    public function authenticateSystem(string $tenantId): void
    {
        $this->clearAuthentication();

        $user = $this->users['ak2000'];
        $this->userContainer->setUser($this->users['ak2000']);

        $this->contextService()->addExtra('tenantId', $user->tenantId);
        $this->contextService()->addExtra('tenantName', $user->tenant->name);
        $this->contextService()->addExtra('userId', $user->id);
        $this->contextService()->addExtra('role', $user->role);
    }

    #[Override]
    public function authenticateUser(string $apiKey): void
    {
        $this->clearAuthentication();

        $this->userContainer->setUser($this->users["ak{$apiKey}"] ?? null);

        if ($this->currentUser() === null) {
            throw new InvalidAuthorizationException();
        }

        $this->contextService()->addExtra('tenantId', $this->currentUser()->tenantId);
        $this->contextService()->addExtra('tenantName', $this->currentUser()->tenant->name);
        $this->contextService()->addExtra('userId', $this->currentUser()->id);
        $this->contextService()->addExtra('role', $this->currentUser()->role);
    }

    #[Override]
    public function clearAuthentication(?string $apiKey = null): void
    {
        $this->contextService()->addExtra('tenantId', null);
        $this->contextService()->addExtra('tenantName', null);
        $this->contextService()->addExtra('userId', null);
        $this->contextService()->addExtra('role', null);

        $this->userContainer->setUser(null);
        LocalClock::defaultTimezone('Europe/Madrid');
    }
}
