<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Contracts;

use Splitstack\Shaper\Shapes;

/**
 * A DTO/VO that can fake itself. Implemented by the {@see Shapes}
 * trait, which proxies to `Shaper::make(self::class)`.
 */
interface Shapeable
{
    /** @param array<string, mixed> $overrides */
    public static function fake(array $overrides = []): static;
}
