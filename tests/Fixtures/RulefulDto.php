<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Tests\Fixtures;

use Splitstack\Shaper\Contracts\RulesItself;
use Splitstack\Shaper\HasSelfRules;
use Splitstack\Shaper\Shape;

final class RulefulDto implements RulesItself
{
    use HasSelfRules;

    public function __construct(
        public readonly string $id,
        #[Shape('string|min:3|max:10')]
        public readonly string $code,
        #[Shape('integer|between:1,5')]
        public readonly int $quantity,
        #[Shape('email', optional: 0.5)]
        public readonly ?string $altEmail,
    ) {}
}
