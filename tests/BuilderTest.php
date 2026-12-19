<?php

declare(strict_types=1);

use Splitstack\Shaper\Shaper;
use Splitstack\Shaper\Tests\Fixtures\Email;

it('can build a series of itself', function (): void {
    Shaper::of(Email::class)
        ->count(100)
        ->make();
});
