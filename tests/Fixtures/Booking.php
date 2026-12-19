<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Tests\Fixtures;

use Faker\Generator;
use Splitstack\Shaper\Recipe;
use Splitstack\Shaper\Shape;
use Splitstack\Shaper\ShapeUsing;

/** A recipe that covers only some fields; the rest resolve per field. */
#[ShapeUsing(BookingRecipe::class)]
final class Booking
{
    public function __construct(
        public readonly string $room,
        #[Shape('integer|between:1,4')]
        public readonly int $guests,
    ) {}
}

final class BookingRecipe implements Recipe
{
    /** @return array<string, mixed> */
    public function fake(Generator $faker): array
    {
        return ['room' => 'suite-'.$faker->numberBetween(1, 9)];
    }
}
