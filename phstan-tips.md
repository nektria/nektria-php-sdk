# Tipos especiales de PHPStan

Referencia para **PHPStan 2.4.0** y el SDK PHP de Nektria. Puedes usar estos tipos en `@param`, `@return` y `@var`. El tipo PHPDoc debe ser compatible con el tipo nativo de PHP.

| Si necesitas expresar… | Usa |
|---|---|
| Peso entero que admite cero | `non-negative-int` |
| Cantidad de al menos una unidad | `positive-int` |
| Porcentaje entero | `int<0, 100>` |
| Latitud | [`latitude`](#coordenadas-en-el-sdk) |
| Longitud geográfica | [`longitude`](#coordenadas-en-el-sdk) |
| Número de pedido que admite `'0'` | `non-empty-string` |
| Correo electrónico validado | `email` |
| Contraseña de 6 a 256 caracteres | `string<6, 256>` |
| Nombre de 2 a 10 caracteres | [`string<2, 10>`](#longitud-y-expresiones-regulares) |
| Dos letras mayúsculas ASCII | [`regex-string<'/^[A-Z]{2}$/D'>`](#longitud-y-expresiones-regulares) |
| Líneas de pedido con índices enteros | [`nlist<OrderLine>`](#arrays-listas-e-iterables) |
| Pedidos por código | [`nmap<Order>`](#arrays-listas-e-iterables) |
| Valores con claves enteras o de texto | [`array<mixed>`](#arrays-listas-e-iterables) |
| Filas de un CSV | [`nmatrix<string>`](#arrays-listas-e-iterables) |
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

Usa `array<T>` en PHPDoc cuando las claves puedan ser enteras o de texto. Este tipo admite ambos tipos de clave en el mismo array. Si conoces el tipo de las claves, usa los alias globales de [la configuración del SDK](extension.neon). El tipo nativo de PHP sigue siendo `array`.

| Alias | Definición en PHPStan | Claves |
|---|---|---|
| `nmap<T>` | `array<non-empty-string, T>` | Cadenas de texto no vacías. |
| `nlist<T>` | `array<int, T>` | Enteros, incluidos índices negativos o con saltos. |
| `nmatrix<T>` | `array<int, array<int, T>>` | Enteros en ambos niveles. Las filas pueden tener distintas longitudes. |

La regla `nektria.arrayKey` rechaza `T[]`, `list<T>` y las formas de dos argumentos `array<K, T>`, incluidas `array<int, T>` y `array<string, T>`. También revisa tipos anidados y alias locales de PHPStan. Sustituye `T` por el tipo del valor o decláralo con `@template`.

```php
/**
 * @param nmap<nlist<Order>> $ordersByArea
 * @param nmatrix<float> $polygon
 * @param nlist<non-empty-string> $postalCodes
 * @param nmap<non-negative-int> $weights
 * @param non-empty-array<string, positive-int> $capacities
 */
```

Tanto `['a', 'b']` como `[0 => 'a', 2 => 'b']` son `nlist<string>`. Si necesitas índices consecutivos desde cero y puedes descartar las claves originales, usa `array_values()`.

Para exigir al menos un elemento, usa `non-empty-array<int, T>` o `non-empty-array<string, T>`. Para admitir también objetos iterables, usa `iterable<int, T>` o `iterable<string, T>`. En `class-string-map<T of Foo, T>`, cada clave es un nombre de clase compatible con `Foo` y cada valor es una instancia del tipo asociado a su clave.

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
 *     products: non-empty-array<int, string>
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

## Activar la configuración compartida del SDK

El SDK centraliza las reglas, las extensiones y el nivel de análisis en [extension.neon](extension.neon). En el `phpstan.neon` del microservicio, sustituye los registros y las inclusiones que ya cubre el SDK por esta entrada.

```neon
includes:
    - '%currentWorkingDirectory%/vendor/nektria/php-sdk/extension.neon'
```

Conserva los ajustes locales, como la ruta al XML del contenedor de Symfony. El microservicio necesita los paquetes de desarrollo que referencia la configuración compartida. Composer instala las dependencias de desarrollo del proyecto raíz.

Registra cada nueva regla o extensión común una sola vez en `extension.neon` del SDK. Cuando la versión esté disponible, los microservicios que ya usan esta configuración recibirán los cambios con `composer update nektria/php-sdk`.

## Longitud y expresiones regulares

| Tipo del SDK | Valores admitidos |
|---|---|
| `string<2, 10>` | Entre 2 y 10 caracteres, ambos incluidos. |
| `string<3, 3>` | Exactamente 3 caracteres, por ejemplo `'día'`. |
| `string<min, 10>` | De 0 a 10 caracteres. |
| `string<2, max>` | Al menos 2 caracteres. |
| `regex-string<'/^[A-Z]{2}$/D'>` | Dos letras ASCII mayúsculas, por ejemplo `'ES'`. |
| `regex-string<'/^[0-9]{5}$/D'>\|null` | Cinco dígitos o `null`. Conserva ceros iniciales como en `'08001'`. |

PHPStan y los validadores del SDK miden la longitud con `mb_strlen($value, 'UTF-8')`. Cada punto de código cuenta una vez. Una letra con el acento escrito como carácter separado o un emoji compuesto pueden ocupar varios puntos de código.

Usa un patrón PCRE literal con delimitadores. `preg_match()` busca una coincidencia en cualquier parte del texto. Para exigir que coincida todo el valor, los ejemplos usan `^` y `$` con el modificador `D`, que evita aceptar un salto de línea final. El formato de dos letras también admite `'ZZ'`. Si necesitas un país válido, comprueba además el catálogo de países.

```php
use Nektria\Util\Validate;
use Nektria\Util\ValidateOpt;

/** @return string<6, 256>|null */
function readPassword(?string $value): ?string
{
    ValidateOpt::password($value);

    return $value;
}

/** @return string<2, 10> */
function readName(string $value): string
{
    Validate::minMaxString($value, 2, 10);

    return $value;
}

/** @return regex-string<'/^[A-Z]{2}$/D'>|null */
function readCountryCode(?string $value): ?string
{
    ValidateOpt::regexp($value, '/^[A-Z]{2}$/D');

    return $value;
}

/**
 * @param string<2, 10> $name
 * @param regex-string<'/^[A-Z]{2}$/D'>|null $country
 */
function saveArea(string $name, ?string $country): void
{
    // ...
}

saveArea('día', 'ES');
saveArea(readName('Madrid'), readCountryCode(null));
```

`Validate::minString($value, 6)` exige al menos 6 caracteres y permite que PHPStan infiera `string<6, max>`. Puedes combinarlo con `maxString()` en cualquier orden. Para una contraseña, `ValidateOpt::password($value)` admite `null` o entre 6 y 256 caracteres. `ValidateEach::password($values)` comprueba todos los elementos e infiere `nlist<string<6, 256>>`.

`Validate::email($value)` usa `FILTER_VALIDATE_EMAIL`. El tipo `email` también sirve como `non-empty-string`. PHPStan comprueba los literales con el mismo validador que el SDK.

PHPStan comprueba los literales y los tipos de retorno. Conserva los límites conocidos al analizar la llamada. Usa el mismo patrón en la anotación y en `regexp()`, ya que la extensión no deduce si dos expresiones distintas son equivalentes.

## UUID en el SDK

`uuid` sigue el formato que acepta [`Validate::uuid4()`](src/Util/Validate.php) para UUID v4 en minúsculas. Un error como `Class App\Message\Order\uuid not found` suele indicar que la configuración de PHPStan no ha cargado la extensión.

| Expresión | Tipo que conoce PHPStan con la extensión activa |
|---|---|
| `StringUtil::uuid4()` | `uuid` |
| `$data->retrieveId('shiftId')` en `ArrayDataFetcher` | `uuid` |
| `$data->getId('shiftId')` en `ArrayDataFetcher` | `uuid\|null` |
| `Validate::uuid4($id)` | Tras la llamada, `$id` cumple `uuid`. |
| `ValidateEach::uuid4($ids)` | Tras la llamada, `$ids` pasa de `nlist<string>` a `nlist<uuid>`. |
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

## Coordenadas en el SDK

La extensión [CoordinateResolver](src/PHPStan/CoordinateResolver.php) interpreta `latitude` como `float<-90, 90>` y `longitude` como `float<-180, 180>`. PHPStan comprueba los rangos, por lo que un valor de 120 grados sirve como longitud y queda fuera del intervalo de la latitud.

```php
use Nektria\Util\ArrayDataFetcher;

/** @return array{latitude, longitude} */
function readPoint(ArrayDataFetcher $data): array
{
    return [
        $data->retrieveLatitude('point.latitude'),
        $data->retrieveLongitude('point.longitude'),
    ];
}
```

`getCoordinates('point')` devuelve `array{latitude, longitude}|null`. Si existe el campo, ambas coordenadas son obligatorias. Los lectores de coordenadas admiten el cero. Al construir una dirección, `getAddress()` mantiene la convención del SDK de guardar el par `[0.0, 0.0]` si falta una coordenada o alguna vale cero.

Para valores externos que ya son `float`, `Validate::latitude()` y `Validate::longitude()` comprueban el rango y permiten que PHPStan lo deduzca. Las variantes de `ValidateOpt` admiten `null`. Cuando se crea `Address` directamente, el constructor presupone que los datos ya se han validado.

## Leer y validar campos con ArrayDataFetcher

En [ArrayDataFetcher](src/Util/ArrayDataFetcher.php), `get…` devuelve `null` si falta el campo o su valor es nulo. En ese caso `retrieve…` lanza `MissingRequestParamException`. Ambos rechazan un valor presente que incumpla la restricción con `InvalidRequestParamException` (HTTP 400).

Para cada nombre de la tabla existen cuatro lectores. Por ejemplo, `getRangeInt`, `retrieveRangeInt`, `getRangeIntNList` y `retrieveRangeIntNList` comparten los mismos límites. El primer parámetro es siempre un `non-empty-string` con el nombre del campo. Las variantes `NList` conservan las claves enteras, admiten un array vacío y señalan el índice del elemento inválido, por ejemplo `prices.2`.

| Nombre | Valor o restricción |
|---|---|
| `Int`, `Float` | Entero o decimal finito. |
| `PositiveInt`, `PositiveFloat` | Mayor que cero. |
| `NonPositiveInt`, `NonPositiveFloat` | Menor o igual que cero. |
| `NegativeInt`, `NegativeFloat` | Menor que cero. |
| `NonNegativeInt`, `NonNegativeFloat` | Mayor o igual que cero. |
| `MinInt`, `MinFloat` | Desde `$min`, incluido. |
| `MaxInt`, `MaxFloat` | Hasta `$max`, incluido. |
| `RangeInt`, `RangeFloat` | Entre `$min` y `$max`, ambos incluidos. |
| `Percentile` | Entre 0 y 1, ambos incluidos. Devuelve `float<0, 1>`. |
| `String` | Cadena de texto, incluida la cadena vacía. |
| `NonEmptyString` | Texto no vacío tras normalizar los espacios. Se admite `'0'`. |
| `MinString`, `MaxString` | Solo el mínimo o el máximo de caracteres indicado. |
| `MinMaxString` | Entre `$minLength` y `$maxLength` caracteres, ambos incluidos. |
| `Email` | Dirección de correo válida, de tipo `email`. |
| `Password` | De 6 a 256 caracteres, de tipo `string<6, 256>`. |
| `LocalDate` | Fecha local de tipo `LocalClock`. Las variantes `NList` leen cada fecha con `retrieveLocalDate()`. |

Los lectores de enteros admiten enteros, decimales integrales representables y cadenas enteras canónicas. Los de decimales convierten los enteros y las cadenas numéricas a `float` y rechazan `NAN` e infinitos. Los de texto solo aceptan cadenas y aplican `StringUtil::trim()`. Las cadenas `'true'`, `'false'` y `'null'` se leen como texto.

```php
use Nektria\Util\ArrayDataFetcher;

$data = new ArrayDataFetcher(['name' => ' día ', 'weight' => '0', 'prices' => [1, '2.5']]);

$name = $data->retrieveMinMaxString('name', 3, 3);   // 'día', string<3, 3>
$weight = $data->getNonNegativeInt('weight');        // 0, non-negative-int|null
$prices = $data->retrieveRangeFloatNList('prices', 1, 3); // [1.0, 2.5], nlist<float<1, 3>>
```

Para comprobar valores sin convertirlos, usa `Validate` con el nombre en minúscula inicial, por ejemplo `Validate::rangeFloat($price, 1, 3)`. `ValidateOpt` permite `null` y `ValidateEach` requiere un array con claves enteras y elementos no nulos. Estos métodos lanzan `InvalidArgumentException` si falla la validación.

`getPercentile('percentile')` equivale a `getRangeFloat('percentile', 0, 1)`. Los validadores `percentile()` también admiten los enteros `0` y `1` sin convertirlos. Para un valor de tipo `?float`, `ValidateOpt::percentile($value)` permite a PHPStan deducir `float<0, 1>|null`.

PHPStan conserva cada límite conocido, incluso si el otro es una variable. Si el mínimo supera al máximo, emite `nektria.invalidRange` o `nektria.invalidLengthRange`. Los límites numéricos deben ser finitos y las longitudes deben ser enteros no negativos. Una configuración incorrecta lanza `InvalidArgumentException` incluso con campos ausentes o listas vacías.

También existen pares `get…` y `retrieve…` para `Latitude`, `Longitude`, `Array` y `ScalarNMap`. Devuelven respectivamente `latitude`, `longitude`, `array<mixed>` y `nmap<scalar|null>`, con `|null` en los lectores opcionales.

`getNMap('metadata')` devuelve `nmap<mixed>|null` y `retrieveNMap('metadata')` devuelve `nmap<mixed>`. Ambos conservan los valores sin modificarlos, incluidos los arrays anidados y `null`. Tanto estos lectores como los de `ScalarNMap` exigen claves de texto no vacías en el primer nivel. Un mapa vacío es válido.

### Migrar los nombres anteriores

Aplica los mismos cambios a los prefijos `get` y `retrieve`, y a las tres clases `Validate`, `ValidateOpt` y `ValidateEach`.

| Antes | Ahora |
|---|---|
| `getNaturalInt($field)`, `getNaturalFloat($field)` | `getNonNegativeInt($field)`, `getNonNegativeFloat($field)` |
| `getLimitedString($field, $min, $max)` | `getMinMaxString($field, $min, $max)` |
| `getLimitedString($field, $min)` | `getMinMaxString($field, $min, 256)` para conservar el máximo anterior |
| `getLimitedString('password', 6, 256)` | `getPassword('password')` |
| `notEmpty($value)` | `nonEmptyString($value)` |
| `naturalNumber($value)` | `nonNegativeInt($value)` o `nonNegativeFloat($value)` según el tipo |
| `percentileNumber($value)` | `percentile($value)` |
| `minLength($value, $min, $max)` | `minMaxString($value, $min, $max)` |
| `minLength($value, $min)` | `minMaxString($value, $min, 256)` para conservar el máximo anterior |
| `maxLength($value, $max)` | `maxString($value, $max)` |

### Ejemplo aplicado a NewSaveOrder

Valida al leer la petición y declara en el mensaje los tipos que necesita el constructor. Este ejemplo muestra una parte de los campos.

```php
use Nektria\Util\ArrayDataFetcher;

final readonly class NewSaveOrder
{
    /**
     * @param non-empty-string $orderNumber
     * @param non-empty-string|null $area
     * @param non-negative-int|null $weight
     * @param uuid|null $shiftId
     */
    public function __construct(
        public string $orderNumber,
        public ?string $area,
        public ?int $weight,
        public ?string $shiftId,
    ) {}
}

function readOrder(ArrayDataFetcher $data): NewSaveOrder
{
    return new NewSaveOrder(
        orderNumber: $data->retrieveNonEmptyString('orderNumber'),
        area: $data->getNonEmptyString('area'),
        weight: $data->getNonNegativeInt('weight'),
        shiftId: $data->getId('shiftId'),
    );
}
```

PHPStan avisa con `staticMethod.alreadyNarrowedType` si repites una validación que ya garantiza el tipo, por ejemplo `ValidateOpt::nonNegativeInt($order->weight)` o `ValidateOpt::uuid4($order->shiftId)`. También reconoce `nonEmptyString()`, `minString()`, `maxString()` y las comparaciones numéricas `greaterThan()` y `greaterOrEqualThan()` con cero. El PHPDoc por sí solo no valida datos en ejecución.

## Formatos que necesitan validación adicional

PHPStan 2.4.0 no incluye tipos específicos para URL, IP, fechas, horas, JSON, Base64, códigos de país, códigos postales, teléfonos o cadenas hexadecimales. Puedes usar `regex-string` del SDK cuando baste con comprobar el formato mediante un patrón.

Para estos formatos, valida el valor en tiempo de ejecución. Si quieres que PHPStan distinga el resultado de un `string` genérico, puedes implementar un [tipo PHPDoc personalizado](https://phpstan.org/developing-extensions/custom-phpdoc-types) como el [tipo UUID del SDK](src/PHPStan/UuidType.php).

[Referencia completa de tipos PHPDoc de PHPStan](https://phpstan.org/writing-php-code/phpdoc-types)
