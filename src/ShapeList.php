<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

use Attribute;

/**
 * Fakes a native `array` as a list of N instances of a nested DTO/VO, which a
 * plain type hint cannot express.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final class ShapeList
{
    /** @param class-string $of */
    public function __construct(
        public readonly string $of,
        public readonly int $count = 3,
    ) {}
}
