<?php

declare(strict_types=1);

namespace Nektria\Util;

use IteratorAggregate;
use Nektria\Entity\EntityInterface;

use function count;
use function in_array;

class ArrayUtil
{
    /**
     * @template T
     * @param nlist<T> $list
     * @param T $item
     * @return nlist<T>
     */
    public static function addUnique(array $list, mixed $item): array
    {
        if (in_array($item, $list, true)) {
            return $list;
        }

        $list[] = $item;

        return self::unique($list);
    }

    /**
     * @template T
     * @param nlist<T>|IteratorAggregate<int, T> $list
     * @param callable(T): non-empty-string $callback
     * @return nmap<nlist<T>>
     */
    public static function classify(array | IteratorAggregate $list, callable $callback): array
    {
        $result = [];
        foreach ($list as $item) {
            $key = $callback($item);
            $result[$key] ??= [];
            $result[$key][] = $item;
        }

        return $result;
    }

    /**
     * @template T
     * @param nlist<T> $array1
     * @param nlist<T> $array2
     * @return nlist<T>
     */
    public static function commonItems(array $array1, array $array2): array
    {
        return array_intersect($array1, $array2);
    }

    /**
     * @template T
     * @param nlist<T> $new
     * @param nlist<T> $old
     * @return array{
     *     added: nlist<T>,
     *     removed: nlist<T>,
     * }
     */
    public static function diff(array $new, array $old): array
    {
        return [
            'added' => array_diff($new, $old),
            'removed' => array_diff($old, $new),
        ];
    }

    /**
     * @template T
     * @param nlist<T> $smallOne
     * @param nlist<T> $bigOne
     */
    public static function isSubset(array $smallOne, array $bigOne): bool
    {
        return count(array_diff($smallOne, $bigOne)) === 0;
    }

    /**
     * @template T
     * @param nlist<T>|IteratorAggregate<int, T> $list
     * @param callable(T): non-empty-string $callback
     * @return nmap<T>
     */
    public static function mapify(array | IteratorAggregate $list, callable $callback, bool $keepFirst = false): array
    {
        $result = [];
        foreach ($list as $item) {
            $key = $callback($item);
            if (isset($result[$key]) && !$keepFirst) {
                continue;
            }

            $result[$key] = $item;
        }

        return $result;
    }

    /**
     * @template T
     * @param nlist<T> $list
     * @return nmap<T>
     */
    public static function mapifyArray(array $list, string $field): array
    {
        return self::mapify($list, static fn (array $item) => $item[$field] ?? 'null');
    }

    /**
     * @template T of EntityInterface
     * @param nlist<T> $list
     * @return nmap<T>
     */
    public static function mapifyEntities(array $list): array
    {
        return self::mapify($list, static fn (EntityInterface $item) => $item->id());
    }

    /**
     * @template T
     * @param nlist<T> $list
     * @param T $item
     * @return nlist<T>
     */
    public static function remove(array $list, mixed $item): array
    {
        $key = array_search($item, $list, true);
        if ($key === false) {
            return $list;
        }

        unset($list[$key]);

        return array_values($list);
    }

    /**
     * @template T
     * @param nlist<T> $array1
     * @param nlist<T> $array2
     */
    public static function sameItems(array $array1, array $array2): bool
    {
        $diffs = self::diff($array1, $array2);

        return count($diffs['added']) === 0 && count($diffs['removed']) === 0;
    }

    /**
     * @template T
     * @param nlist<T> $list
     * @return nlist<T>
     */
    public static function unique(array $list): array
    {
        return array_values(array_unique($list));
    }
}
