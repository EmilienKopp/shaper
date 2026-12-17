<?php

declare(strict_types=1);

use Faker\Factory;
use Splitstack\Shaper\LaravelRuleSpecParser;

beforeEach(function (): void {
    $this->parser = new LaravelRuleSpecParser;
});

it('accepts everything fake() produces', function (string $expression): void {
    $faker = Factory::create();
    $predicate = $this->parser->predicate($expression);

    foreach (range(1, 50) as $_) {
        expect($predicate($this->parser->fake($expression, $faker)))->toBeTrue();
    }
})->with([
    'email',
    'uuid',
    'url',
    'ip',
    'boolean',
    'in:a,b,c',
    'integer|between:1,5',
    'string|min:3|max:10',
    'string|size:8',
    'numeric|min:10',
    'array|min:1',
    'array|between:2,4',
]);

it('rejects values outside the shape', function (): void {
    expect($this->parser->predicate('integer|between:1,5')(9))->toBeFalse()
        ->and($this->parser->predicate('string|min:3')('ab'))->toBeFalse()
        ->and($this->parser->predicate('array|min:1')([]))->toBeFalse()
        ->and($this->parser->predicate('email')('not-an-email'))->toBeFalse()
        ->and($this->parser->predicate('in:a,b,c')('z'))->toBeFalse();
});

it('sizes arrays by count, strings by length, numbers by value', function (): void {
    expect($this->parser->predicate('array|between:1,2')(['a', 'b']))->toBeTrue()
        ->and($this->parser->predicate('array|between:1,2')(['a', 'b', 'c']))->toBeFalse()
        ->and($this->parser->predicate('string|max:3')('abc'))->toBeTrue()
        ->and($this->parser->predicate('integer|max:3')(3))->toBeTrue();
});

it('treats null per the nullable token', function (): void {
    expect($this->parser->predicate('nullable|email')(null))->toBeTrue()
        ->and($this->parser->predicate('email')(null))->toBeFalse();
});

it('describes the shape in a human message', function (): void {
    expect($this->parser->message('email'))->toBe('must be a valid email address')
        ->and($this->parser->message('array|min:1'))->toBe('must be an array and must be at least 1')
        ->and($this->parser->message('integer|between:1,5'))->toBe('must be an integer and must be between 1 and 5');
});
