<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

use Attribute;

/**
 * Declares a field's shape with Laravel validation syntax. One declaration drives
 * both validation (the rules are handed straight to the validator) and faking
 * (the rules are interpreted into a conforming random value).
 *
 * Inert metadata: it carries no behaviour and no faker dependency.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final class Shape
{
    public function __construct(
        /** Pipe-delimited Laravel rules, e.g. 'string|min:1|max:3', 'email', 'integer|between:1,100'. */
        public readonly string $rules,
        /** Draw from the faker's unique() modifier when faking. */
        public readonly bool $unique = false,
        /** Probability (0..1) that a faked value is null; also adds `nullable` to the rules. */
        public readonly ?float $optional = null,
    ) {}
}
