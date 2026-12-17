<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Tests\Fixtures;

use Faker\Generator;
use Splitstack\Shaper\Recipe;
use Splitstack\Shaper\ShapeUsing;

#[ShapeUsing(DateRangeRecipe::class)]
final class DateRange
{
    public function __construct(
        public readonly string $checkIn,
        public readonly string $checkOut,
    ) {}
}

final class DateRangeRecipe implements Recipe
{
    /** @return array<string, mixed> */
    public function fake(Generator $faker): array
    {
        $checkIn = $faker->dateTimeBetween('-10 days', 'now');

        return [
            'checkIn' => $checkIn->format('Y-m-d'),
            'checkOut' => $faker->dateTimeInInterval($checkIn, '+5 days')->format('Y-m-d'),
        ];
    }
}
