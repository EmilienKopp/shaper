<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

use Attribute;

/**
 * Class-level escape hatch for cross-field invariants a per-field rule cannot
 * express (e.g. check-in before check-out). Hands the whole attribute bag to one
 * {@see Recipe}; every other field still resolves per-field.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final class ShapeUsing
{
    /** @param class-string<Recipe> $recipe */
    public function __construct(
        public readonly string $recipe,
    ) {}
}
