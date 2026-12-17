<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

/**
 * Gives a DTO/VO a `::fake()` that shapes an instance of itself. Satisfies
 * {@see Contracts\Shapeable}.
 */
trait Shapes
{
    /** @param array<string, mixed> $overrides */
    public static function fake(array $overrides = []): static
    {
        /** @var static */
        return Shaper::make(self::class, $overrides);
    }
}
