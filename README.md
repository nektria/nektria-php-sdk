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
| `nmap<T>` | `array<non-empty-string, T>` | `nmap<string>` for headers |
| `nlist<T>` | `array<int, T>` | `nlist<Order>` for orders |
| `nmatrix<T>` | `array<int, array<int, T>>` | `nmatrix<string>` for CSV rows |

Integer keys may have gaps. For example, `[2 => 'a', 8 => 'b']` is a valid
`nlist<string>`. In `nmatrix<T>`, both levels use integer keys and rows can
have different lengths. Use `nmap<nlist<Order>>` for orders grouped by a non-empty
string key. An empty map is valid.

The `nektria.arrayKey` rule rejects `T[]`, `list<T>` and two-argument
`array<K, T>` types, including `array<int, T>` and `array<string, T>`.
It also checks nested types and local type aliases.
Array shapes and tuples remain available for fixed fields.

### Scalar inputs

`ArrayDataFetcher` provides optional `get…` and required `retrieve…` methods.
Append `NList` to validate each item and preserve its integer key. For example,
`getRangeFloatNList('prices', 0.5, 10)` returns `nlist<float<0.5, 10>>|null`.
Both endpoints are inclusive. The equivalent validators are
`Validate::rangeFloat()`, `ValidateOpt::rangeFloat()` and `ValidateEach::rangeFloat()`.

`getPercentile('percentile')` returns `float<0, 1>|null`. The required reader
and both `NList` variants use the same inclusive range. The three `percentile()`
validators also accept the integers `0` and `1` and preserve the input type.

String readers require actual strings. Lengths count UTF-8 code points.
`getMinString('name', 2)` only checks the lower bound. Use
`getMinMaxString('name', 2, 30)` for both limits. `getPassword('password')`
returns `string<6, 256>|null` and `getEmail('email')` returns `email|null`.
The SDK also supports `uuid` and `regex-string<'pattern'>`.

See the [reader and validator guide](phstan-tips.md#leer-y-validar-campos-con-arraydatafetcher)
and the [migration table](phstan-tips.md#migrar-los-nombres-anteriores).
Run `composer test` for runtime checks and `composer check` for the PHPStan assertions.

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
