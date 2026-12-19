# Shaper

Declare a field's shape once, in Laravel rule syntax. The same declaration both **validates** incoming data and **fakes** DTOs and value objects for your tests. No more drift between the factory that builds a fixture and the rules that validate the real thing.

```php
use Splitstack\Shaper\Shape;

final class Email
{
    public function __construct(
        #[Shape('email')]
        public readonly string $value,
    ) {}
}

Shaper::make(Email::class)->value;  // "jane.doe@example.org"  (a valid email)
Shaper::rules(Email::class);        // ['value' => ['email']]
```

The faked value passes the rules the same `#[Shape]` yields. That is the one contract the package exists to keep.

## Install

```bash
composer require splitstack/shaper
```

Requires PHP 8.3+. The default parser speaks real Laravel validation, so it pulls in `illuminate/validation`; faking itself leans only on `fakerphp/faker`. Swap the parser via `Shaper::using()` for a dialect with no Laravel coupling.

## Faking

`Shaper::make()` reflects a constructor and fills each parameter by walking a resolution ladder, stopping at the first layer that applies:

1. an explicit **override** you pass in
2. a class-level **`#[ShapeUsing]`** recipe (for cross-field invariants)
3. the parameter's **`#[Shape]`** or **`#[ShapeList]`** attribute
4. a **typed class** (recurse into it, resolve an enum, or use a registered type)
5. a **name heuristic** (`email`, `*_at`, `id`/`uuid`, `url`, `phone`, `name`/`title`)
6. a **primitive fallback** from the parameter's type

```php
use Splitstack\Shaper\Shape;
use Splitstack\Shaper\ShapeList;

final class OrderDto
{
    public function __construct(
        public readonly string $id,                      // name heuristic → uuid
        #[Shape('string|min:3|max:10')]
        public readonly string $code,
        #[Shape('integer|between:1,5')]
        public readonly int $quantity,
        public readonly Email $email,                    // recurse into Email
        public readonly Status $status,                  // random enum case
        #[ShapeList(Email::class, 2)]
        public readonly array $cc,                       // list of 2 faked Emails
        #[Shape('email', optional: 1.0)]
        public readonly ?string $altEmail,               // null with probability 1.0
    ) {}
}

$order = Shaper::make(OrderDto::class);
```

### Overrides, states and batches

```php
Shaper::make(OrderDto::class, ['code' => 'FIXED', 'quantity' => 99]);

Shaper::factory(OrderDto::class)
    ->state(['code' => 'ABC'])
    ->count(3)
    ->make();   // list<OrderDto>, each with code 'ABC'
```

The terminal verb is `make()`, never `create()`: nothing is persisted.

### Reproducible fixtures

```php
Shaper::seed(1234);   // same seed → same objects
// ...
Shaper::seed(null);   // reset
```

### A `::fake()` on the class itself

Pull in the `Shapes` trait for an Eloquent-style `::fake()` that shapes an instance of the class, and implement `Shapeable` to type against it.

```php
use Splitstack\Shaper\Contracts\Shapeable;
use Splitstack\Shaper\Shape;
use Splitstack\Shaper\Shapes;

final class Point implements Shapeable
{
    use Shapes;

    public function __construct(
        #[Shape('integer|between:1,5')] public readonly int $x,
        #[Shape('integer|between:1,5')] public readonly int $y,
    ) {}
}

Point::fake();              // Point
Point::fake(['x' => 42]);   // overrides pass straight through
```

## Validation

`Shaper::rules()` returns the rules for a class's `#[Shape]` parameters, keyed by name and ready to merge into a FormRequest. Parameters without a `#[Shape]` get no rule (faking guesses; validation never does).

```php
public function rules(): array
{
    return Shaper::rules(OrderDto::class);
    // ['code' => ['string', 'min:3', 'max:10'], 'quantity' => ['integer', 'between:1,5'], ...]
}
```

A `#[Shape(optional: ...)]` field gets `nullable` prepended automatically.

## Attributes

| Attribute | Target | Purpose |
| --- | --- | --- |
| `#[Shape($rules, $unique, $optional)]` | parameter / property | A field's shape as a pipe-delimited rule string. `unique: true` never repeats a value for that rule string within one `make()` or factory batch, and throws an `OverflowException` once none is left; `optional: 0..1` is the probability of null and adds `nullable` to the rules. |
| `#[ShapeList($of, $count)]` | parameter / property | Fakes a native `array` as a list of `$count` nested DTOs/VOs, which a type hint alone cannot express. |
| `#[ShapeUsing($recipe)]` | class | Hands the whole object to a `Recipe` for cross-field invariants a per-field rule cannot state (e.g. check-in before check-out). |

### A recipe for cross-field invariants

```php
use Splitstack\Shaper\Recipe;
use Splitstack\Shaper\ShapeUsing;

#[ShapeUsing(DateRangeRecipe::class)]
final class DateRange
{
    public function __construct(
        public readonly string $checkIn,
        public readonly string $checkOut,
    ) {}
}

final class DateRangeRecipe implements Recipe
{
    public function fake(Generator $faker): array
    {
        $checkIn = $faker->dateTimeBetween('-10 days', 'now');

        return [
            'checkIn'  => $checkIn->format('Y-m-d'),
            'checkOut' => $faker->dateTimeInInterval($checkIn, '+5 days')->format('Y-m-d'),
        ];
    }
}
```

## Supported rules

The default parser understands the common faking-relevant rules: `in:`, `boolean`, `email`, `uuid`, `ulid`, `url`, `ip`/`ipv4`, `date`/`date_format`, the numeric family (`integer`, `int`, `numeric`, `digits`) with `between`/`size`/`min`/`max` bounds, and string length via `min`/`max`/`size` (with `alpha_num` for alphanumerics). Anything else fakes as a bounded random string. Every token is still passed through verbatim on the validation side.

## Custom dialects

The package core depends only on the `RuleSpecParser` contract, which interprets a `#[Shape]` expression in every direction (`fake()`, `rules()`, `predicate()`, `message()`). The default `LaravelRuleSpecParser` runs the real Laravel validator for `predicate()`, so its semantics are Laravel's own; swap in your own to use a different dialect, or one with no Laravel coupling at all.

```php
Shaper::using(new MyParser);
```

## Faking types you cannot annotate

Built-ins and third-party classes resolve through a `TypeRegistry`. `DateTime`, `DateTimeImmutable`, and (if present) `Carbon`/`CarbonImmutable` are registered out of the box.

## Related

[`splitstack/shaper-invariants`](https://github.com/EmilienKopp/shaper-invariants) composes Shaper with [`splitstack/invariants`](https://github.com/EmilienKopp/invariants): it enforces `#[Shape]` declarations as runtime invariants on live objects and property-tests DTOs by faking many instances and asserting each against both its shapes and its domain rules. Optional; install it only if you want runtime enforcement on top of faking and validation.

## Development

```bash
composer test   # Pest
composer type   # PHPStan (level 6)
composer lint   # Pint
```

## License

MIT.
