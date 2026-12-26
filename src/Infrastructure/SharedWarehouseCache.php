<?php

declare(strict_types=1);

namespace Nektria\Infrastructure;

use Nektria\Document\WarehouseSharedInfo;
use Nektria\Exception\ResourceNotFoundException;

/**
 * @extends SharedRedisCache<WarehouseSharedInfo>
 */
class SharedWarehouseCache extends SharedRedisCache
{
    /**
     * @param uuid $warehouseId
     */
    public function read(string $warehouseId): WarehouseSharedInfo
    {
        $data = $this->getItem($warehouseId);

        if ($data === null) {
            throw new ResourceNotFoundException('Warehouse', $warehouseId);
        }

        $this->save($data);

        return $data;
    }

    /**
     * @param uuid $warehouseId
     */
    public function remove(string $warehouseId): void
    {
        $this->removeItem($warehouseId);
    }

    public function save(WarehouseSharedInfo $warehouse): void
    {
        $this->setItem(
            $warehouse->id,
            $warehouse,
            1209600,
        );
    }
}
