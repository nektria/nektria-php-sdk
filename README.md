# Nektria PHP-SDK

Php tools used for Nektria PHP software.

## Console commands

* Generate A Password
    * `bin/console debug:random:password` _creates an 8 character long password without special chars_
    * `bin/console debug:random:password -f 16 -c` _creates a 16 character long password with special chars_

* Generate A Uuid
    * `bin/console debug:random:uuid`

rm -Rf /tmp/phpstan/

## PHPStan UUID type

The SDK enables `uuid` in its own PHPStan configuration. In a consuming project,
add the following entry to the existing `includes` list in the configuration
used by PHPStan. If the Docker validation tools pass `-c /scripts/phpstan.neon`,
add it to that configuration.

```neon
includes:
    - '%currentWorkingDirectory%/vendor/nektria/php-sdk/phpstan-uuid.neon'
```

The native PHP type stays `string`. The PHPDoc type `uuid` follows
`Validate::uuid4()` and accepts lowercase UUID v4 strings. Use `uuid|null`
for nullable fields.

```php
use Nektria\Util\Validate;

/** @return uuid */
function readId(string $value): string
{
    Validate::uuid4($value);

    return $value;
}

/** @param uuid|null $shiftId */
function assignShift(?string $shiftId): void
{
    // ...
}
```

PHPStan checks literals and requires validation for arbitrary strings.
`ValidateOpt::uuid4()` preserves nullability. PHPStan also recognizes UUIDs
returned by `StringUtil::uuid4()`, `ArrayDataFetcher::getId()` and
`ArrayDataFetcher::retrieveId()`. Keep runtime validation for external inputs.
