<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

use Faker\Generator;

/**
 * A whole-object faking recipe, referenced by {@see ShapeUsing}. Returns the
 * attribute bag keyed by constructor parameter name; the resolver splats it.
 */
interface Recipe
{
    /** @return array<string, mixed> */
    public function fake(Generator $faker): array;
}
