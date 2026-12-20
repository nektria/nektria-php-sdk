# Tipos especiales de PHPStan

Referencia para **PHPStan 2.4.0** y el SDK PHP de Nektria. Puedes usar estos tipos en `@param`, `@return`, `@var` y `@property`. El tipo PHPDoc debe ser compatible con el tipo nativo de PHP.

| Si necesitas expresar… | Usa |
|---|---|
| Peso entero que admite cero | `non-negative-int` |
| Cantidad de al menos una unidad | `positive-int` |
| Porcentaje entero | `int<0, 100>` |
| Latitud | `float<-90, 90>` |
| Número de pedido que admite `'0'` | `non-empty-string` |
| Una o más líneas de pedido | `non-empty-list<OrderLine>` |
| Identificador opcional de turno | `uuid\|null` con la [extensión del SDK](#uuid-en-el-sdk) |

**PHPStan comprueba el código sin ejecutarlo.** Mantén la validación de los datos que entran por HTTP, mensajes o ficheros. Si un argumento tiene tipo `int` y el método exige `non-negative-int`, PHPStan necesita poder descartar los valores negativos antes de la llamada.

## Números

Los [rangos de enteros y decimales](https://phpstan.org/writing-php-code/phpdoc-types#integer-ranges) incluyen ambos extremos. `min` y `max` permiten dejar un lado sin límite explícito.

| Restricción | Enteros | Decimales |
|---|---|---|
| Mayor que cero | `positive-int` | `positive-float` |
| Menor que cero | `negative-int` | `negative-float` |
| Mayor o igual que cero | `non-negative-int` | `non-negative-float` |
| Menor o igual que cero | `non-positive-int` | `non-positive-float` |
| Distinto de cero | `non-zero-int` | `negative-float\|positive-float` |
| Entre dos límites | `int<0, 100>` | `float<0, 1.5>` |
| Solo límite inferior | `int<1, max>` | `float<0.5, max>` |
| Solo límite superior | `int<min, 50>` | `float<min, 100.0>` |
| Valor finito | Cualquier `int` | `finite-float` excluye `INF`, `-INF` y `NAN` |

`non-negative-int` equivale a `int<0, max>`. Para un decimal finito que además sea positivo, usa `positive-float&finite-float`.

```php
/**
 * @param int<1, 7> $dayOfWeek
 * @param int<0, 23> $hour
 * @param int<0, 59> $minute
 * @param float<-90, 90> $latitude
 * @param float<-180, 180> $longitude
 */
```

Las [máscaras de bits](https://phpstan.org/writing-php-code/phpdoc-types#integer-masks) aceptan el cero y las combinaciones obtenidas mediante el operador OR binario.

| Tipo | Significado |
|---|---|
| `int-mask<1, 4>` | Admite `0`, `1`, `4` y `5`. |
| `int-mask-of<1\|4>` | Define la misma máscara a partir de una unión. |
| `int-mask-of<Flags::FLAG_*>` | Usa las constantes de la clase que empiezan por `FLAG_`. |

## Cadenas

| Tipo | Qué admite | Ejemplo |
|---|---|---|
| `non-empty-string` | Cualquier cadena salvo `''` | `'0'` |
| `non-falsy-string`, `truthy-string` | Cadenas que se evalúan como verdaderas | `'pedido'` |
| `numeric-string` | Cadenas que pasan `is_numeric()` | `'12.50'`, `'1e3'` |
| `decimal-int-string` | Cadenas que PHP convierte en enteros al usarlas como claves de array | `'-123'`, `'0'` |
| `non-decimal-int-string` | Cadenas que conservan el tipo `string` como claves | `'001'`, `'+1'`, `'ABC'` |
| `lowercase-string` | Cadenas que `strtolower()` deja intactas | `'abc123'` |
| `uppercase-string` | Cadenas que `strtoupper()` deja intactas | `'ES'` |
| `non-empty-lowercase-string` | Cadenas no vacías que `strtolower()` deja intactas | `'es'` |
| `non-empty-uppercase-string` | Cadenas no vacías que `strtoupper()` deja intactas | `'PT'` |
| `literal-string` | Literales escritos en el código o compuestos a partir de literales | `'orders'` |
| `non-empty-literal-string` | Literales no vacíos | `'orders'` |
| `callable-string` | Nombres de funciones o métodos invocables | `'strlen'` |

### Cómo elegir entre `non-empty-string` y `non-falsy-string`

| Valor | `non-empty-string` | `non-falsy-string` |
|---|---|---|
| `''` | No | No |
| `'0'` | Sí | No |
| `' '` | Sí | Sí |
| `'hola'` | Sí | Sí |

Ambos tipos admiten espacios. Si el campo debe contener texto visible, aplica `trim()` y comprueba el resultado. Para un código de país, `non-empty-uppercase-string` también admite `'123'`. La longitud y la pertenencia al catálogo de países requieren comprobaciones adicionales.

### Nombres de clases y enumeraciones

| Tipo | Significado |
|---|---|
| `class-string` | Nombre de clase conocido, por ejemplo `Order::class`. |
| `class-string<Command>` | Nombre de una clase compatible con `Command`. |
| `interface-string`, `trait-string` | En PHPStan 2.4.0 se resuelven como `class-string` y no garantizan por sí solos que el nombre corresponda a una interfaz o un trait. |
| `enum-string` | Nombre de una enumeración, por ejemplo `OrderStatus::class`. |
| `value-of<OrderStatus>` | Valores escalares de una enumeración con valores asociados, por ejemplo `'pending'` o `'completed'`. |

Consulta los [tipos avanzados de cadenas](https://phpstan.org/writing-php-code/phpdoc-types#other-advanced-string-types) y [`class-string`](https://phpstan.org/writing-php-code/phpdoc-types#class-string).

## Escalares y valores mixtos

| Tipo | Valores |
|---|---|
| `number` | `int\|float` |
| `numeric` | `int\|float\|numeric-string` |
| `scalar` | `int\|float\|string\|bool` |
| `empty-scalar` | `0`, `0.0`, `''`, `'0'` y `false` |
| `non-empty-scalar` | Escalares que se evalúan como verdaderos |
| `mixed` | Cualquier valor |
| `empty` | Los valores de `empty-scalar`, además de `null` y `[]` |
| `non-empty-mixed` | Valores que se evalúan como verdaderos |
| `true`, `false`, `null` | Exclusivamente el valor indicado |

PHPStan también acepta `integer`, `boolean` y `double` como nombres alternativos de `int`, `bool` y `float`.

## Arrays, listas e iterables

En los ejemplos, `K` representa el tipo de la clave y `T` o `V` el del valor. Sustitúyelos por tipos concretos o decláralos mediante `@template`.

| Tipo | Significado |
|---|---|
| `array-key` | Clave de array, `int` o `string`. |
| `T[]`, `array<T>` | Array de valores de tipo `T`. |
| `array<K, V>` | Array con claves y valores tipados. |
| `non-empty-array<T>`, `non-empty-array<K, V>` | Array con al menos un elemento. |
| `associative-array` | En esta versión equivale a `array`. Para exigir claves de texto, usa `array<string, T>`. |
| `list<T>` | Array con claves enteras consecutivas desde cero y en orden. |
| `non-empty-list<T>` | Lista con al menos un elemento. |
| `iterable<T>`, `iterable<K, V>` | Array u objeto iterable con valores y, opcionalmente, claves tipadas. |
| `class-string-map<T of Foo, T>` | Cada clave es un nombre de clase compatible con `Foo` y cada valor es una instancia del tipo asociado a su clave. |

```php
/**
 * @param non-empty-list<Order> $orders
 * @param list<non-empty-string> $postalCodes
 * @param array<string, non-negative-int> $weights
 * @param non-empty-array<string, positive-int> $capacities
 */
```

`['a', 'b']` es una lista. `[0 => 'a', 2 => 'b']` es un array con un salto en los índices. Tras filtrar un array, usa `array_values()` si necesitas recuperar una lista y puedes descartar las claves originales.

### Estructuras de arrays y objetos

Las [estructuras de arrays](https://phpstan.org/writing-php-code/phpdoc-types#array-shapes) permiten especificar los campos y sus tipos.

```php
/**
 * @param array{
 *     orderNumber: non-empty-string,
 *     weight: non-negative-int|null,
 *     latitude: float<-90, 90>,
 *     longitude: float<-180, 180>,
 *     comments?: string,
 *     products: non-empty-list<string>
 * } $order
 */
```

La clave `weight` es obligatoria y su valor puede ser `null`. La clave `comments` puede faltar y, si existe, debe contener un `string`.

| Tipo | Significado |
|---|---|
| `array{}` | Array vacío. |
| `array{foo: int, bar?: string}` | Campo obligatorio y campo opcional. |
| `array{foo: int, ...}` | Permite otras claves. |
| `array{foo: int, ...<string, int>}` | Las claves adicionales son cadenas y sus valores son enteros. |
| `array{int, string}`, `list{int, string}` | Tupla de dos elementos en el orden indicado. |
| `list{int, string, ...<int>}` | Tupla seguida de cero o más enteros. |
| `non-empty-array{a?: int, b?: string}` | Al menos una de las dos claves debe estar presente. |
| `non-empty-list{int, string}` | Lista no vacía de estructura fija. |
| `object{foo: int, bar?: string}` | Propiedades públicas de solo lectura para el análisis. |
| `object{foo: int}&\stdClass` | Estructura de objeto que permite escribir la propiedad. |

## Literales, constantes y tipos derivados

Puedes limitar un parámetro a valores concretos, a [constantes de una clase](https://phpstan.org/writing-php-code/phpdoc-types#literals-and-constants) o a una combinación de ambos.

```php
use Nektria\Service\RoleManager;

/**
 * @param 'pending'|'accepted'|'cancelled' $status
 * @param 'ES'|'FR'|'PT' $country
 * @param 15|30|45|60 $duration
 * @param RoleManager::ROLE_* $role
 */
```

| Tipo | Significado |
|---|---|
| `Foo::BAR`, `SOME_CONSTANT` | Valor de una constante de clase o global. |
| `Foo::*` | Valores de todas las constantes de la clase. |
| `self::TYPE_*`, `Foo::*_STATUS`, `Foo::*STATUS*` | Constantes seleccionadas por prefijo, sufijo o fragmento del nombre. |
| `key-of<T>` | Claves posibles del tipo `T`. |
| `value-of<T>` | Valores posibles de un array o de una enumeración con valores asociados. |
| `T[K]` | Tipo del elemento de `T` con clave `K`. |
| `new<T>` | Tipo de la instancia correspondiente al nombre de clase `T`. |
| `template-type<T, C, 'K'>` | Argumento genérico asignado al parámetro `K` de la clase o interfaz `C` en `T`. |

```php
final class Countries
{
    public const CODES = ['ES' => 'España', 'FR' => 'Francia', 'PT' => 'Portugal'];

    /**
     * @param key-of<self::CODES> $code
     * @return value-of<self::CODES>
     */
    public static function name(string $code): string
    {
        return self::CODES[$code];
    }
}
```

Con esta declaración, `Countries::name('ES')` es válido y PHPStan marca `Countries::name('DE')`. Si amplías `CODES`, los tipos se actualizan automáticamente.

## Funciones y objetos invocables

| Tipo | Significado |
|---|---|
| `callable` | Cualquier invocable. |
| `callable-string`, `callable-array`, `callable-object` | Invocables representados por una cadena, un array o un objeto. |
| `pure-callable` | Invocable sin efectos secundarios. |
| `\Closure`, `pure-Closure` | Una clausura y su variante sin efectos secundarios. |
| `static-closure` | Clausura sin un objeto `$this` asociado. |
| `static-pure-closure` | Clausura estática sin efectos secundarios. |

Puedes especificar la [firma de un invocable](https://phpstan.org/writing-php-code/phpdoc-types#callables), incluidos parámetros opcionales, referencias y argumentos variádicos.

```php
/**
 * @param callable(Order): bool $filter
 * @param pure-callable(string): non-empty-string $formatter
 * @param callable(int, int=): string $optionalArgument
 * @param callable(string &$value): void $mutator
 * @param callable(float...): (int|null) $aggregate
 * @param \Closure<T>(T, int): T $transform
 */
```

## Combinaciones, genéricos y retornos

| Expresión | Significado |
|---|---|
| `positive-int\|null` | Unión. Se admite cualquiera de los tipos. |
| `Countable&Iterator` | Intersección. Se deben cumplir ambos tipos. |
| `(Foo&Bar)\|null` | Agrupación mediante paréntesis. |
| `($id is positive-int ? Order : null)` | El tipo de retorno depende del argumento. |
| `Collection<Order>`, `Map<string, Order>` | Clases genéricas con uno o varios parámetros de tipo. |
| `Collection<covariant Order>` | Permite colecciones de subtipos de `Order` y restringe las escrituras. |
| `Collection<contravariant Order>` | Permite colecciones de tipos más generales que `Order` y restringe las lecturas. |
| `Collection<*>` | Se desconoce el argumento genérico y se restringen las operaciones que dependen de él. |
| `self`, `parent` | Clase que declara el método o su clase padre. |
| `static` | Clase determinada por el enlace estático tardío. |
| `$this` | La misma instancia sobre la que se llamó al método. |
| `void` | La función termina sin devolver un valor útil. |
| `never` | La función nunca retorna normalmente. También se aceptan `noreturn`, `never-return`, `never-returns` y `no-return`. |
| `resource`, `open-resource`, `closed-resource` | En PHPStan 2.4.0 los tres se resuelven como `resource`. |

Más detalles en [genéricos](https://phpstan.org/writing-php-code/phpdoc-types#generics) y [retornos condicionales](https://phpstan.org/writing-php-code/phpdoc-types#conditional-return-types).

## UUID en el SDK

`uuid` es una extensión propia de Nektria. Sigue el formato que acepta [`Validate::uuid4()`](src/Util/Validate.php) para UUID v4 en minúsculas. El SDK ya la registra en [phpstan.neon](phpstan.neon).

En un microservicio, instala una versión del SDK que incluya [phpstan-uuid.neon](phpstan-uuid.neon) y añade esta entrada al bloque `includes` de la configuración que utiliza PHPStan.

```neon
includes:
    - '%currentWorkingDirectory%/vendor/nektria/php-sdk/phpstan-uuid.neon'
```

Si el comando de validación utiliza `-c`, comprueba la ruta que sigue a esa opción. Un error como `Class App\Message\Order\uuid not found` suele indicar que esa configuración no ha cargado la extensión.

| Expresión | Tipo que conoce PHPStan con la extensión activa |
|---|---|
| `StringUtil::uuid4()` | `uuid` |
| `$data->retrieveId('shiftId')` en `ArrayDataFetcher` | `uuid` |
| `$data->getId('shiftId')` en `ArrayDataFetcher` | `uuid\|null` |
| `Validate::uuid4($id)` | Tras la llamada, `$id` cumple `uuid`. |
| `ValidateOpt::uuid4($id)` | Si `$id` era `?string`, tras la llamada cumple `uuid\|null`. |

```php
use Nektria\Util\Validate;

/** @return uuid */
function readShiftId(string $value): string
{
    Validate::uuid4($value);

    return $value;
}
```

### Ejemplo aplicado a NewSaveOrder

Este ejemplo reducido muestra cómo declarar las restricciones que ya comprueba el constructor del mensaje. Al incorporar una anotación, revisa también las llamadas que pasan valores de tipo `string` o `int` sin validar.

```php
use Nektria\Util\Validate;
use Nektria\Util\ValidateOpt;

final readonly class NewSaveOrder
{
    /**
     * @param non-empty-string $orderNumber
     * @param non-empty-string|null $area
     * @param non-negative-int|null $weight
     * @param non-empty-string|null $shopperCode
     * @param uuid|null $shiftId
     */
    public function __construct(
        public string $orderNumber,
        public ?string $area,
        public ?int $weight,
        public ?string $shopperCode,
        public ?string $shiftId,
    ) {
        Validate::notEmpty($orderNumber);
        ValidateOpt::notEmpty($area);
        ValidateOpt::naturalNumber($weight);
        ValidateOpt::notEmpty($shopperCode);
        ValidateOpt::uuid4($shiftId);
    }
}
```

Antes de aplicar `non-negative-int|null` a `productLines`, `warehouseDelayTime`, `transportDelayTime`, `firstSlotDelayTime`, `windowsOpened` o `daysOpened`, confirma que el dominio excluye los negativos. El constructor actual no comprueba esos rangos.

### Cómo validar un entero recibido por la API

En esta versión del SDK, `Validate::notEmpty()` y `Validate::naturalNumber()` comprueban el valor en ejecución. La extensión de UUID solo enseña a PHPStan a interpretar las llamadas a `uuid4()`. Para que PHPStan deduzca el rango de un entero, puedes usar una condición explícita.

```php
/** @return non-negative-int|null */
function readWeight(?int $weight): ?int
{
    if ($weight !== null && $weight < 0) {
        throw new \InvalidArgumentException('El peso debe ser mayor o igual que cero.');
    }

    return $weight;
}
```

Otra opción para futuros validadores del SDK es declarar [`@phpstan-assert`](https://phpstan.org/writing-php-code/narrowing-types#custom-type-checking-functions-and-methods) cuando el método garantice el tipo indicado para todas las entradas aceptadas.

## Formatos que necesitan validación adicional

PHPStan 2.4.0 no incluye tipos específicos para correo electrónico, URL, IP, fechas, horas, JSON, Base64, códigos de país, códigos postales, teléfonos o cadenas hexadecimales. Tampoco admite `string<2, 10>` para limitar la longitud ni `regex-string<...>` para imponer una expresión regular.

Para estos formatos, valida el valor en tiempo de ejecución. Si quieres que PHPStan distinga el resultado de un `string` genérico, puedes implementar un [tipo PHPDoc personalizado](https://phpstan.org/developing-extensions/custom-phpdoc-types) como el [tipo UUID del SDK](src/PHPStan/UuidType.php).

[Referencia completa de tipos PHPDoc de PHPStan](https://phpstan.org/writing-php-code/phpdoc-types)
