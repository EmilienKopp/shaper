<?php

declare(strict_types=1);

use Faker\Factory as FakerFactory;
use Splitstack\Shaper\LaravelRuleSpecParser;

beforeEach(function (): void {
    $this->parser = new LaravelRuleSpecParser;
    $this->faker = FakerFactory::create();
    $this->draw = fn (string $expression, int $times = 300): array => array_map(
        fn (): mixed => $this->parser->fake($expression, $this->faker),
        range(1, $times),
    );
});

it('passes rules straight through, in order and verbatim', function (): void {
    expect($this->parser->rules('string|min:1|max:3'))->toBe(['string', 'min:1', 'max:3'])
        ->and($this->parser->rules('Email|in:A, B'))->toBe(['Email', 'in:A, B']);
});

it('trims tokens and drops empty ones', function (): void {
    expect($this->parser->rules(' string || min:1 |'))->toBe(['string', 'min:1'])
        ->and($this->parser->rules(''))->toBe([]);
});

it('prepends nullable only when the field is optional and lacks it', function (): void {
    expect($this->parser->rules('email', nullable: true))->toBe(['nullable', 'email'])
        ->and($this->parser->rules('email|nullable', nullable: true))->toBe(['email', 'nullable'])
        ->and($this->parser->rules('email'))->toBe(['email']);
});

it('fakes the PHP type a typed property expects', function (string $expression, string $type): void {
    foreach (($this->draw)($expression, 20) as $value) {
        expect(get_debug_type($value))->toBe($type);
    }
})->with([
    ['integer|between:1,5', 'int'],
    ['numeric', 'int'],
    ['numeric|between:0.5,0.9', 'float'],
    ['boolean', 'bool'],
    ['email', 'string'],
    ['digits:4', 'string'],
    ['string|min:3', 'string'],
    ['array|min:1', 'array'],
]);

it('reaches every value of a bounded range, not just part of it', function (string $expression, callable $measure, array $expected): void {
    $seen = array_unique(array_map($measure, ($this->draw)($expression)));
    sort($seen);

    expect($seen)->toBe($expected);
})->with([
    'integer between' => ['integer|between:1,3', fn (int $v): int => $v, [1, 2, 3]],
    'negative integers' => ['integer|min:-3|max:-1', fn (int $v): int => $v, [-3, -2, -1]],
    'integer below 1' => ['integer|max:-2|min:-4', fn (int $v): int => $v, [-4, -3, -2]],
    'string between' => ['string|between:3,5', 'strlen', [3, 4, 5]],
    'string min max' => ['string|min:4|max:6', 'strlen', [4, 5, 6]],
    'string size' => ['string|size:8', 'strlen', [8]],
    'array between' => ['array|between:2,4', 'count', [2, 3, 4]],
    'array size' => ['array|size:3', 'count', [3]],
    'array default' => ['array', 'count', [1, 2, 3]],
    'in set' => ['in:a,b,c', fn (string $v): string => $v, ['a', 'b', 'c']],
    'boolean' => ['boolean', fn (bool $v): int => (int) $v, [0, 1]],
    'digits' => ['digits:3', 'strlen', [3]],
]);

it('fakes a date in the declared format', function (): void {
    foreach (($this->draw)('date_format:d/m/Y H:i', 20) as $value) {
        expect($value)->toMatch('#^\d{2}/\d{2}/\d{4} \d{2}:\d{2}$#');
    }
});
