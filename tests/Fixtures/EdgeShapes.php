<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Tests\Fixtures;

use Splitstack\Shaper\Shape;
use Splitstack\Shaper\ShapeList;

final class EdgeShapes
{
    /**
     * @param  list<Email>  $none
     * @param  list<Email>  $defaultCount
     */
    public function __construct(
        #[Shape('in:a,b,c', unique: true)]
        public readonly string $letter,
        #[Shape('email', optional: 0.0)]
        public readonly ?string $never,
        #[Shape('email', optional: 0.5)]
        public readonly ?string $sometimes,
        #[ShapeList(Email::class, 0)]
        public readonly array $none,
        #[ShapeList(Email::class)]
        public readonly array $defaultCount,
    ) {}
}
