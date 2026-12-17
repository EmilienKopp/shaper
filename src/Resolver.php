<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

use BackedEnum;
use Faker\Generator;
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
 * enum, name heuristic, primitive fallback), then splats it as named arguments.
 */
final class Resolver
{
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

            return array_map(fn (): object => $this->resolve($spec->of), range(1, $spec->count));
        }

        if ($shape = ($param->getAttributes(Shape::class)[0] ?? null)) {
            return $this->fakeShape($shape->newInstance());
        }

        $type = $this->namedType($param);
        if ($type !== null && ! $type->isBuiltin()) {
            return $this->resolveClass($type->getName());
        }

        $byName = $this->byName($param->getName(), $type);
        if ($byName !== self::MISS) {
            return $byName;
        }

        return $this->primitive($type?->getName());
    }

    private function fakeShape(Shape $shape): mixed
    {
        if ($shape->optional !== null && $this->faker->boolean((int) round($shape->optional * 100))) {
            return null;
        }

        $faker = $shape->unique ? $this->faker->unique() : $this->faker;

        return $this->parser->fake($shape->rules, $faker);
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
        return $this->resolve($class);
    }

    /** @param class-string<UnitEnum> $enum */
    private function randomCase(string $enum): UnitEnum|BackedEnum
    {
        $cases = (new ReflectionEnum($enum))->getCases();

        return $cases[$this->faker->numberBetween(0, count($cases) - 1)]->getValue();
    }

    private const MISS = "\0shaper-miss";

    private function byName(string $name, ?ReflectionNamedType $type): mixed
    {
        $name = strtolower($name);

        return match (true) {
            (bool) preg_match('/(^|_)e?mail$/', $name) => $this->faker->safeEmail(),
            (bool) preg_match('/_at$|date|time/', $name) => $this->faker->dateTimeBetween('-1 year', '+1 year')->format('Y-m-d H:i:s'),
            (bool) preg_match('/(^|_)(uuid|guid|id)$/', $name) => $this->faker->uuid(),
            (bool) preg_match('/url|uri|link/', $name) => $this->faker->url(),
            (bool) preg_match('/phone|tel/', $name) => $this->faker->phoneNumber(),
            (bool) preg_match('/name|title|label/', $name) => $this->faker->words(2, true),
            default => self::MISS,
        };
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
