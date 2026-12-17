<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Tests\Fixtures;

enum Status: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Pending = 'pending';
}
