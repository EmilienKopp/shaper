<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

use BackedEnum;
use Faker\Generator;
use OverflowException;
use ReflectionClass;
use ReflectionEnum;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;
use Splitstack\Shaper\Contracts\RuleSpecParser;
use UnitEnum;

/**
 * Reflects a class constructor and builds a complete attribute bag by walking the
 * resolution ladder per parameter (override, {@see Shape}, type registry / recurse /
 * enum, primitive fallback), then splats it as named arguments.
 */
final class Resolver
{
    private const UNIQUE_TRIES = 10000;

    /**
     * The unique-value memory for the generation currently in flight. Scoped to one
     * {@see resolve()} / {@see resolveMany()} call so a batch never repeats a value,
     * yet it is released the moment that call returns.
     *
     * @var array<string, array<string, true>> expression => values already returned
     */
    private array $unique = [];

    /** Depth of the {@see resolve()} / {@see resolveMany()} call currently open. */
    private int $depth = 0;

    public function __construct(
        private readonly Generator $faker,
        private readonly RuleSpecParser $parser,
        private readonly TypeRegistry $types = new TypeRegistry,
    ) {}

    /**
     * @param  class-string  $class
     * @param  array<string, mixed>  $overrides
     */
    public function resolve(string $class, array $overrides = []): object
    {
        return $this->inUniqueScope(fn (): object => $this->build($class, $overrides));
    }

    /**
     * Build $count instances in one unique scope, so `unique: true` fields stay
     * distinct across the whole batch.
     *
     * @param  class-string  $class
     * @param  array<string, mixed>  $overrides
     * @return list<object>
     */
    public function resolveMany(string $class, int $count, array $overrides = []): array
    {
        return $this->inUniqueScope(fn (): array => array_map(
            fn (): object => $this->build($class, $overrides),
            array_fill(0, $count, null),
        ));
    }

    /**
     * Run $generate with a unique-value memory active (a nested call inherits its
     * caller's) and release it once the outermost call returns.
     *
     * @template T
     *
     * @param  callable(): T  $generate
     * @return T
     */
    private function inUniqueScope(callable $generate): mixed
    {
        $this->depth++;
        try {
            return $generate();
        } finally {
            if (--$this->depth === 0) {
                $this->unique = [];
            }
        }
    }

    /**
     * @param  class-string  $class
     * @param  array<string, mixed>  $overrides
     */
    private function build(string $class, array $overrides = []): object
    {
        $ref = new ReflectionClass($class);

        $recipeBag = $this->recipeBag($ref);
        $ctor = $ref->getConstructor();

        if ($ctor === null) {
            return $ref->newInstance();
        }

        $bag = [];
        foreach ($ctor->getParameters() as $param) {
            $name = $param->getName();

            if (array_key_exists($name, $overrides)) {
                $bag[$name] = $overrides[$name];
            } elseif (array_key_exists($name, $recipeBag)) {
                $bag[$name] = $recipeBag[$name];
            } else {
                $bag[$name] = $this->resolveParam($param);
            }
        }

        return $ref->newInstanceArgs(array_values($bag));
    }

    /**
     * @param  ReflectionClass<object>  $ref
     * @return array<string, mixed>
     */
    private function recipeBag(ReflectionClass $ref): array
    {
        $attr = $ref->getAttributes(ShapeUsing::class)[0] ?? null;
        if ($attr === null) {
            return [];
        }

        /** @var class-string<Recipe> $recipe */
        $recipe = $attr->newInstance()->recipe;

        return (new $recipe)->fake($this->faker);
    }

    private function resolveParam(ReflectionParameter $param): mixed
    {
        if ($list = ($param->getAttributes(ShapeList::class)[0] ?? null)) {
            $spec = $list->newInstance();

            return array_map(fn (): object => $this->build($spec->of), array_fill(0, $spec->count, null));
        }

        if ($shape = ($param->getAttributes(Shape::class)[0] ?? null)) {
            return $this->fakeShape($shape->newInstance());
        }

        $type = $this->namedType($param);
        if ($type !== null && ! $type->isBuiltin()) {
            return $this->resolveClass($type->getName());
        }

        return $this->primitive($type?->getName());
    }

    private function fakeShape(Shape $shape): mixed
    {
        if ($shape->optional !== null && $this->faker->boolean((int) round($shape->optional * 100))) {
            return null;
        }

        if (! $shape->unique) {
            return $this->parser->fake($shape->rules, $this->faker);
        }

        // Faker's unique() returns a proxy, not a Generator, so the parser cannot take
        // it. Deduplicate here instead, per expression, against the active batch's memory.
        for ($try = 0; $try < self::UNIQUE_TRIES; $try++) {
            $value = $this->parser->fake($shape->rules, $this->faker);
            $key = serialize($value);
            if (! isset($this->unique[$shape->rules][$key])) {
                $this->unique[$shape->rules][$key] = true;

                return $value;
            }
        }

        throw new OverflowException("No unique value left for #[Shape('{$shape->rules}')] after ".self::UNIQUE_TRIES.' tries.');
    }

    private function resolveClass(string $class): mixed
    {
        if ($this->types->has($class)) {
            return $this->types->make($class, $this->faker);
        }

        if (enum_exists($class)) {
            /** @var class-string<UnitEnum> $class */
            return $this->randomCase($class);
        }

        /** @var class-string $class */
        return $this->build($class);
    }

    /** @param class-string<UnitEnum> $enum */
    private function randomCase(string $enum): UnitEnum|BackedEnum
    {
        $cases = (new ReflectionEnum($enum))->getCases();

        return $cases[$this->faker->numberBetween(0, count($cases) - 1)]->getValue();
    }

    private function primitive(?string $type): mixed
    {
        return match ($type) {
            'int' => $this->faker->numberBetween(1, 10000),
            'float' => $this->faker->randomFloat(2, 0, 10000),
            'bool' => $this->faker->boolean(),
            'array' => [],
            default => $this->faker->words(3, true),
        };
    }

    private function namedType(ReflectionParameter $param): ?ReflectionNamedType
    {
        $type = $param->getType();

        if ($type instanceof ReflectionNamedType) {
            return $type;
        }

        if ($type instanceof ReflectionUnionType) {
            foreach ($type->getTypes() as $inner) {
                if ($inner instanceof ReflectionNamedType && $inner->getName() !== 'null') {
                    return $inner;
                }
            }
        }

        return null;
    }
}
