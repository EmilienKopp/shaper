<?php

declare(strict_types=1);

use Closure;
use Faker\Generator;
use Splitstack\Shaper\Contracts\RuleSpecParser;
use Splitstack\Shaper\LaravelRuleSpecParser;
use Splitstack\Shaper\Shaper;
use Splitstack\Shaper\Tests\Fixtures\ShoutDto;

afterEach(function (): void {
    Shaper::using(new LaravelRuleSpecParser);
});

it('lets a custom parser replace the Laravel dialect', function (): void {
    Shaper::using(new class implements RuleSpecParser
    {
        public function fake(string $expression, Generator $faker): mixed
        {
            return $expression === 'shout' ? 'HELLO' : $faker->word();
        }

        public function rules(string $expression, bool $nullable = false): array
        {
            return [];
        }

        public function predicate(string $expression): Closure
        {
            return static fn (mixed $value): bool => $value === 'HELLO';
        }

        public function message(string $expression): string
        {
            return 'must be a shout';
        }
    });

    expect(Shaper::make(ShoutDto::class)->message)->toBe('HELLO')
        ->and(Shaper::rules(ShoutDto::class))->toBe(['message' => []]);
});
