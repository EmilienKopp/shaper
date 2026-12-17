<?php

declare(strict_types=1);

use Splitstack\Shaper\Contracts\Shapeable;
use Splitstack\Shaper\Tests\Fixtures\Point;

it('fakes an instance of itself through the trait', function (): void {
    $point = Point::fake();

    expect($point)->toBeInstanceOf(Point::class)->toBeInstanceOf(Shapeable::class)
        ->and($point->x)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(5);
});

it('passes overrides through fake()', function (): void {
    expect(Point::fake(['x' => 42])->x)->toBe(42);
});
