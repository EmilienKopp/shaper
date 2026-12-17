<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

/**
 * Gives a DTO/VO a `rules()` that returns the Laravel rules for its own `#[Shape]`
 * parameters. The rules-side mirror of the `Shapes` trait. Satisfies the
 * `RulesItself` contract.
 */
trait HasSelfRules
{
    /** @return array<string, array<string>|string> */
    public function rules(): array
    {
        return Shaper::rules(self::class);
    }
}
