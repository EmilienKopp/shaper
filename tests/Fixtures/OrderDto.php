<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Tests\Fixtures;

use Splitstack\Shaper\Shape;
use Splitstack\Shaper\ShapeList;

final class OrderDto
{
    /** @param list<Email> $cc */
    public function __construct(
        #[Shape('uuid')]
        public readonly string $id,
        #[Shape('string|min:3|max:10')]
        public readonly string $code,
        #[Shape('integer|between:1,5')]
        public readonly int $quantity,
        public readonly Email $email,
        public readonly Status $status,
        #[ShapeList(Email::class, 2)]
        public readonly array $cc,
        #[Shape('email', optional: 1.0)]
        public readonly ?string $altEmail,
    ) {}
}
