<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Tests\Fixtures;

use Splitstack\Shaper\Contracts\Shapeable;
use Splitstack\Shaper\Shape;
use Splitstack\Shaper\Shapes;

final class Point implements Shapeable
{
    use Shapes;

    public function __construct(
        #[Shape('integer|between:1,5')]
        public readonly int $x,
        #[Shape('integer|between:1,5')]
        public readonly int $y,
    ) {}
}
