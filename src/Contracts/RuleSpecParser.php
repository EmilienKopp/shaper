<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Contracts;

use Faker\Generator;
use Splitstack\Shaper\LaravelRuleSpecParser;

/**
 * Interprets one `#[Shape]` expression in both directions. The default
 * {@see LaravelRuleSpecParser} speaks Laravel validation syntax,
 * but any dialect can be plugged via `Shaper::using()` — including one with no
 * Laravel coupling at all. The package core depends only on this contract.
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
}
