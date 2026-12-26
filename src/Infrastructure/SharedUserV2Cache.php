<?php

declare(strict_types=1);

namespace Nektria\Infrastructure;

use Nektria\Document\User;

/**
 * @extends SharedRedisCache<array{
 *     aiThreadId: string|null,
 *     apiKey: string,
 *     dniNie: non-empty-string|null,
 *     email: non-empty-string,
 *     id: uuid,
 *     name: non-empty-string,
 *     role: non-empty-string,
 *     tenantId: uuid,
 *     warehouses: nlist<uuid>,
 * }>
 */
class SharedUserV2Cache extends SharedRedisCache
{
    public function __construct(
        private readonly SharedTenantCache $sharedTenantCache,
        string $redisDsn,
        string $env,
    ) {
        parent::__construct($redisDsn, $env);
    }

    /**
     * @param non-empty-string $key
     */
    public function read(string $key): ?User
    {
        $data = $this->getItem($key);

        if ($data === null) {
            return null;
        }

        if ($data['id'] === $key) {
            $tenant = $this->sharedTenantCache->read($data['tenantId']);

            if ($tenant === null) {
                return null;
            }

            $user = new User(
                id: $data['id'],
                email: $data['email'],
                name: $data['name'],
                warehouses: $data['warehouses'],
                apiKey: $data['apiKey'],
                role: $data['role'],
                tenantId: $tenant->id,
                tenant: $tenant,
                dniNie: $data['dniNie'],
                aiThreadId: $data['aiThreadId'],
            );

            $this->save($key, $user);

            return $user;
        }

        $user = $this->read($data['id']);

        if ($user !== null) {
            $this->save($key, $user);
        }

        return $user;
    }

    /**
     * @param non-empty-string $key
     */
    public function remove(string $key): void
    {
        $this->removeItem($key);
    }

    /**
     * @param non-empty-string $key
     */
    public function save(string $key, User $user): void
    {
        $data = [
            'aiThreadId' => $user->aiThreadId,
            'apiKey' => $user->apiKey,
            'dniNie' => $user->dniNie,
            'email' => $user->email,
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
            'tenantId' => $user->tenant->id,
            'warehouses' => $user->warehouses,
        ];

        if ($key !== $user->id) {
            $this->setItem(
                $user->id,
                $data,
                1209600,
            );
        }

        $this->setItem(
            $key,
            $data,
            1209600,
        );
    }
}
