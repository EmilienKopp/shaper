<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Contracts;

/**
 * A DTO/VO that can fake itself. Implemented by the `Shapes` trait, which
 * proxies to `Shaper::make(self::class)`.
 */
interface Shapeable
{
    /** @param array<string, mixed> $overrides */
    public static function fake(array $overrides = []): static;
}
