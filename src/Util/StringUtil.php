<?php

declare(strict_types=1);

namespace Nektria\Util;

use Nektria\Exception\NektriaException;
use Random\Randomizer;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Throwable;
use ValueError;

use function sprintf;

use const STR_PAD_LEFT;

class StringUtil
{
    public const string LOWER_CASE = 'abcdefghijklmnopqrstuvwxyz';

    public const string NUMBERS = '0123456789';

    public const string SYMBOLS = '!@#$%^&*()_+{}|:<>?';

    public const string UPPER_CASE = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /**
     * @param positive-int $length
     * @return non-empty-string
     */
    public static function bytes(
        int $length,
        bool $lowerCase = true,
        bool $upperCase = true,
        bool $numbers = true,
        bool $symbols = false,
    ): string {
        $randomizer = new Randomizer();
        $chars = '';
        if ($lowerCase) {
            $chars .= self::LOWER_CASE;
        }
        if ($upperCase) {
            $chars .= self::UPPER_CASE;
        }
        if ($numbers) {
            $chars .= self::NUMBERS;
        }
        if ($symbols) {
            $chars .= self::SYMBOLS;
        }

        if ($chars === '') {
            throw new ValueError('At least one character set must be enabled.');
        }

        return $randomizer->getBytesFromString(
            $chars,
            $length,
        );
    }

    public static function capitalize(string $input): string
    {
        return ucwords(strtolower($input));
    }

    /**
     * @return non-empty-string
     */
    public static function className(object $class): string
    {
        $path = explode('\\', $class::class);

        /** @var non-empty-string $part */
        $part = array_pop($path);

        return $part;
    }

    /**
     * @param non-empty-string $value
     * @param positive-int $length
     */
    public static function fit(string $value, int $length): string
    {
        $value .= '00000000000000000000000000000000';

        return substr($value, 0, $length);
    }

    public static function isUuid4(string $uuid): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid) === 1;
    }

    /**
     * @return non-empty-string
     */
    public static function randomColor(): string
    {
        try {
            return '#' . str_pad(dechex(random_int(0, 0xFFFFFF)), 6, '0', STR_PAD_LEFT);
        } catch (Throwable) {
            return '#000000';
        }
    }

    public static function slug(string $input, bool $trimFirst = true): string
    {
        if ($trimFirst) {
            $input = self::trim($input);
        }

        $slugger = new AsciiSlugger();

        return strtolower($slugger->slug($input)->toString());
    }

    public static function trim(string $input): string
    {
        $result = preg_replace('/\s+/', ' ', trim($input)) ?? '';

        if ($result === ' ') {
            return '';
        }

        return $result;
    }

    /** @return uuid */
    public static function uuid4(): string
    {
        try {
            $id = sprintf(
                '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                random_int(0, 0xFFFF),
                random_int(0, 0xFFFF),
                random_int(0, 0xFFFF),
                random_int(0, 0x0FFF) | 0x4000,
                random_int(0, 0x3FFF) | 0x8000,
                random_int(0, 0xFFFF),
                random_int(0, 0xFFFF),
                random_int(0, 0xFFFF),
            );
            Validate::uuid4($id);

            return $id;
        } catch (Throwable $e) {
            throw NektriaException::extend($e);
        }
    }
}
