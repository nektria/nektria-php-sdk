# Nektria PHP-SDK

Php tools used for Nektria PHP software.

## Console commands

* Generate A Password
    * `bin/console debug:random:password` _creates an 8 character long password without special chars_
    * `bin/console debug:random:password -f 16 -c` _creates a 16 character long password with special chars_

* Generate A Uuid
    * `bin/console debug:random:uuid`

rm -Rf /tmp/phpstan/

## PHPStan string types

The SDK registers `uuid`, `string<min, max>` and `regex-string<'pattern'>` in
[phpstan.neon](phpstan.neon). To enable these types in a consuming project,
copy the service entries for `UuidResolver`, `StringConstraintResolver` and both
instances of `ValidateStringExtension` into its PHPStan configuration.

Length bounds are inclusive. `Validate::minLength()` and `Validate::maxLength()`
count UTF-8 code points, so `día` has length 3. `Validate::regexp()` requires a
successful PCRE match. The corresponding `ValidateOpt` methods also accept `null`.
See [PHPStan examples](phstan-tips.md#longitud-y-expresiones-regulares) for usage.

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
