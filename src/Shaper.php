<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

use Faker\Factory as FakerFactory;
use Faker\Generator;
use ReflectionClass;
use Splitstack\Shaper\Contracts\RuleSpecParser;

/**
 * Entry point. `Shaper::make(Dto::class, [...])` for a one-off, `Shaper::factory(...)`
 * for states and batches, `Shaper::rules(...)` for the validation side of the same
 * `#[Shape]` declarations. `Shaper::using(...)` swaps the {@see RuleSpecParser} that
 * interprets every `#[Shape]` expression.
 */
final class Shaper
{
    private static ?Resolver $resolver = null;

    private static ?Generator $faker = null;

    private static ?RuleSpecParser $parser = null;

    /**
     * @param  class-string  $class
     * @param  array<string, mixed>  $overrides
     */
    public static function make(string $class, array $overrides = []): object
    {
        return self::resolver()->resolve($class, $overrides);
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $class
     * @return Factory<T>
     */
    public static function factory(string $class): Factory
    {
        return new Factory($class, self::resolver());
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $class
     */
    public static function of(string $class): Builder
    {
        return new Builder($class, self::resolver());
    }

    /**
     * The rules for a class's `#[Shape]` parameters, keyed by name and ready to merge
     * into a FormRequest. Parameters without a `#[Shape]` get no rule (faking guesses;
     * validation never does). The representation is whatever the active parser yields.
     *
     * @param  class-string  $class
     * @return array<string, mixed>
     */
    public static function rules(string $class): array
    {
        $ctor = (new ReflectionClass($class))->getConstructor();
        if ($ctor === null) {
            return [];
        }

        $rules = [];
        foreach ($ctor->getParameters() as $param) {
            $attr = $param->getAttributes(Shape::class)[0] ?? null;
            if ($attr !== null) {
                $shape = $attr->newInstance();
                $rules[$param->getName()] = self::parser()->rules($shape->rules, $shape->optional !== null);
            }
        }

        return $rules;
    }

    /** Swap the dialect that interprets `#[Shape]` expressions. */
    public static function using(RuleSpecParser $parser): void
    {
        self::$parser = $parser;
        self::$resolver = null;
    }

    /** Seed the shared faker for reproducible fixtures; pass null to reset. */
    public static function seed(?int $seed): void
    {
        self::$faker = FakerFactory::create();
        self::$resolver = new Resolver(self::$faker, self::parser());

        // A Faker Generator reseeds PHP's global generator at random when destroyed,
        // and it lives in a reference cycle, so that happens whenever the cycle
        // collector runs. Collect dead ones (like the one just replaced) before seeding.
        gc_collect_cycles();
        self::$faker->seed($seed);
    }

    /** The active parser: the dialect that interprets every `#[Shape]` expression. */
    public static function parser(): RuleSpecParser
    {
        return self::$parser ??= new LaravelRuleSpecParser;
    }

    private static function resolver(): Resolver
    {
        if (self::$resolver === null) {
            self::$faker ??= FakerFactory::create();
            self::$resolver = new Resolver(self::$faker, self::parser());
        }

        return self::$resolver;
    }
}
