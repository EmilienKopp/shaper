<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Contracts;

use Closure;
use Faker\Generator;
use Splitstack\Shaper\LaravelRuleSpecParser;

/**
 * Interprets one `#[Shape]` expression in three directions: fake a conforming value,
 * translate to validation rules, and test a value against it (the predicate that
 * powers runtime enforcement). The default {@see LaravelRuleSpecParser} speaks Laravel
 * validation syntax, but any dialect can be plugged via `Shaper::using()` — including
 * one with no Laravel coupling at all. The package core depends only on this contract.
 */
interface RuleSpecParser
{
    /** Interpret the expression into a conforming random value. */
    public function fake(string $expression, Generator $faker): mixed;

    /**
     * Translate the expression into a validation representation (Laravel rules for
     * the default parser). `$nullable` reflects a `#[Shape(optional: ...)]` field.
     *
     * @return array<array-key, mixed>
     */
    public function rules(string $expression, bool $nullable = false): array;

    /**
     * A predicate that answers whether a value conforms to the expression. The
     * inverse of {@see fake()}: everything `fake()` can produce, this accepts.
     *
     * @return Closure(mixed): bool
     */
    public function predicate(string $expression): Closure;

    /**
     * A human phrase describing what the expression requires, e.g. "must be a valid
     * email address". No attribute name: the caller prepends it.
     */
    public function message(string $expression): string;
}
