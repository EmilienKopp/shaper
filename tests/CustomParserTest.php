<?php

declare(strict_types=1);

use Faker\Generator;
use Splitstack\Shaper\Contracts\RuleSpecParser;
use Splitstack\Shaper\Shaper;
use Splitstack\Shaper\Tests\Fixtures\RulefulDto;
use Splitstack\Shaper\Tests\Fixtures\ShoutDto;

/** A dialect that records what it is asked, to show Shaper hands it every expression. */
function recordingParser(): RuleSpecParser
{
    return new class implements RuleSpecParser
    {
        /** @var list<array{string, bool}> */
        public array $rulesCalls = [];

        public function fake(string $expression, Generator $faker): mixed
        {
            return match ($expression) {
                'shout' => 'HELLO',
                'integer|between:1,5' => 3,
                default => $expression,
            };
        }

        public function rules(string $expression, bool $nullable = false): array
        {
            $this->rulesCalls[] = [$expression, $nullable];

            return ['custom' => $expression];
        }

        public function predicate(string $expression): Closure
        {
            return static fn (mixed $value): bool => $value === 'HELLO';
        }

        public function message(string $expression): string
        {
            return 'must be a shout';
        }
    };
}

it('lets a custom parser replace the Laravel dialect on both sides', function (): void {
    Shaper::using(recordingParser());

    expect(Shaper::make(ShoutDto::class)->message)->toBe('HELLO')
        ->and(Shaper::rules(ShoutDto::class))->toBe(['message' => ['custom' => 'shout']])
        ->and(Shaper::parser()->message('shout'))->toBe('must be a shout');
});

it('hands the parser each raw expression and whether the field is optional', function (): void {
    Shaper::using($parser = recordingParser());
    Shaper::rules(RulefulDto::class);

    expect($parser->rulesCalls)->toBe([
        ['string|min:3|max:10', false],
        ['integer|between:1,5', false],
        ['email', true],
    ]);
});

it('keeps the custom parser across a reseed', function (): void {
    Shaper::using(recordingParser());
    Shaper::seed(42);

    expect(Shaper::make(ShoutDto::class)->message)->toBe('HELLO');
});
