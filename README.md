# Nektria PHP-SDK

Php tools used for Nektria PHP software.

## Console commands

* Generate A Password
    * `bin/console debug:random:password` _creates an 8 character long password without special chars_
    * `bin/console debug:random:password -f 16 -c` _creates a 16 character long password with special chars_

* Generate A Uuid
    * `bin/console debug:random:uuid`

rm -Rf /tmp/phpstan/

## Shared PHPStan configuration

The SDK and its consumers load the same rules, extensions and analysis level
from [extension.neon](extension.neon). In a microservice, replace duplicate
includes, rules and service registrations with this single entry in `phpstan.neon`.

```neon
includes:
    - '%currentWorkingDirectory%/vendor/nektria/php-sdk/extension.neon'
```

Keep application settings such as the Symfony container XML path in the
microservice. The application must have the PHPStan packages referenced by
the shared configuration installed as development dependencies.

Register new shared rules and extensions in `extension.neon`. Once the SDK
version is available, consumers can run `composer update nektria/php-sdk` to
pick up the changes. The SDK's own `phpstan.neon` holds its local exceptions.

### Array types

Use `array<T>` in PHPDoc when keys can be integers or strings, including
both in the same array. For example, `getArray()` returns `array<mixed>|null`.
For known key types, use the global aliases below. The native PHP type stays
`array`.

| Alias | PHPStan definition | Example |
|---|---|---|
| `nmap<T>` | `array<string, T>` | `nmap<string>` for headers |
| `nlist<T>` | `array<int, T>` | `nlist<Order>` for orders |
| `nmatrix<T>` | `array<int, array<int, T>>` | `nmatrix<string>` for CSV rows |

Integer keys may have gaps. For example, `[2 => 'a', 8 => 'b']` is a valid
`nlist<string>`. In `nmatrix<T>`, both levels use integer keys and rows can
have different lengths. Use `nmap<nlist<Order>>` for orders grouped by a string key.

The `nektria.arrayKey` rule rejects `T[]`, `list<T>` and two-argument
`array<K, T>` types, including `array<int, T>` and `array<string, T>`.
It also checks nested types and local type aliases.
Array shapes and tuples remain available for fixed fields.

### String types

The shared configuration supports `uuid`, `string<min, max>` and `regex-string<'pattern'>`.

Length bounds are inclusive and count UTF-8 code points, so `día` has length 3.
`Validate::minLength($value, 6)` checks 6 to 256 characters by default. Pass a
third argument for a different maximum, or `PHP_INT_MAX` for a minimum only.
`ValidateOpt::minLength($value, 6)` and `$data->getLimitedString('password', 6)`
both narrow the value to `string<6, 256>|null` in PHPStan. `ValidateEach::minLength()`
applies the same bounds to each string in an array.
`Validate::regexp()` requires a successful PCRE match. The corresponding
`ValidateOpt` methods also accept `null`.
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
