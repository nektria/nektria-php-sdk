<?php

declare(strict_types=1);

namespace Nektria\Infrastructure;

use function count;

/**
 * @extends SharedRedisCache<nlist<string>>
 */
class SharedAlertCache extends SharedRedisCache
{
    /**
     * @param non-empty-string $channel
     * @param non-empty-string $message
     */
    public function addMessage(string $channel, string $message): void
    {
        $items = $this->read($channel);

        if (count($items) >= 100) {
            array_shift($items);
        }

        $items[] = $message;
        $this->setItem($channel, $items, 3600);
    }

    /**
     * @param non-empty-string $channel
     * @return nlist<string>
     */
    public function read(string $channel): array
    {
        return $this->getItem($channel) ?? [];
    }
}
