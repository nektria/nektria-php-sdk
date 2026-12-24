<?php

declare(strict_types=1);

namespace Nektria\Infrastructure;

use Nektria\Document\Tenant;
use Nektria\Document\User;

interface SecurityServiceInterface
{
    public function authenticateApi(string $apiKey): void;

    /**
     * @param uuid $tenantId
     */
    public function authenticateSystem(string $tenantId): void;

    public function authenticateUser(string $apiKey): void;

    /**
     * @param uuid $tenantId
     */
    public function checkAccessToTenant(string $tenantId): void;

    /**
     * @param uuid $warehouseId
     */
    public function checkAccessToWarehouse(string $warehouseId): void;

    public function clearAuthentication(): void;

    public function currentTenant(): ?Tenant;

    public function currentUser(): ?User;

    /**
     * @param uuid $warehouseId
     */
    public function hasAccessToWarehouse(string $warehouseId): bool;

    public function retrieveCurrentTenant(): Tenant;

    public function retrieveCurrentUser(): User;

    /**
     * @param nlist<non-empty-string> $roles
     */
    public function validateRole(array $roles): void;
}
