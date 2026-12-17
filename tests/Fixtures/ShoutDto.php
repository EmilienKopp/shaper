<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Tests\Fixtures;

use Splitstack\Shaper\Shape;

final class ShoutDto
{
    public function __construct(
        #[Shape('shout')]
        public readonly string $message,
    ) {}
}
