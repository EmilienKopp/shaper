<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Tests\Fixtures;

use Splitstack\Shaper\Shape;

final class Email
{
    public function __construct(
        #[Shape('email')]
        public readonly string $value,
    ) {}
}
