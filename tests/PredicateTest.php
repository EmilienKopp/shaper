<?php

declare(strict_types=1);

use Splitstack\Shaper\LaravelRuleSpecParser;

beforeEach(function (): void {
    $this->parser = new LaravelRuleSpecParser;
});

it('accepts a value on the edge of the shape and rejects one just past it', function (string $expression, mixed $inside, mixed $outside): void {
    $predicate = $this->parser->predicate($expression);

    expect($predicate($inside))->toBeTrue()
        ->and($predicate($outside))->toBeFalse();
})->with([
    'string' => ['string', 'abc', 5],
    'integer' => ['integer', 7, 'seven'],
    'integer string' => ['integer', '-12', '1.5'],
    'int alias' => ['int', 7, 7.5],
    'numeric' => ['numeric', '1.5', 'abc'],
    'boolean' => ['boolean', '0', 2],
    'array' => ['array', [], 'a'],
    'email' => ['email', 'jane@example.org', 'not-an-email'],
    'url' => ['url', 'https://example.org/a', 'example dot org'],
    'ip' => ['ip', '10.0.0.1', '10.0.0.256'],
    'uuid' => ['uuid', '550e8400-e29b-41d4-a716-446655440000', '550e8400-e29b-41d4-a716-44665544000g'],
    'ulid' => ['ulid', '01ARZ3NDEKTSV4RRFFQ69G5FAV', '01ARZ3NDEKTSV4RRFFQ69G5FAU'],
    'date' => ['date', '2026-02-28', 'not a date'],
    'alpha_num' => ['alpha_num', 'abc123', 'abc-123'],
    'digits too short' => ['digits:4', '0123', '123'],
    'digits too long' => ['digits:4', 1234, '12345'],
    'digits non-digit' => ['digits:4', '1234', '12a4'],
    'numeric string sized by value' => ['integer|max:10', '10', '11'],
    'in' => ['in:a,b,c', 'c', 'd'],
    'in compares as strings' => ['in:1,2', 2, 3],
    'integer min' => ['integer|min:3', 3, 2],
    'integer max' => ['integer|max:3', 3, 4],
    'integer size' => ['integer|size:3', 3, 4],
    'integer between low' => ['integer|between:1,5', 1, 0],
    'integer between high' => ['integer|between:1,5', 5, 6],
    'string min' => ['string|min:3', 'abc', 'ab'],
    'string max' => ['string|max:3', 'abc', 'abcd'],
    'string size' => ['string|size:3', 'abc', 'ab'],
    'string between' => ['string|between:2,3', 'abc', 'abcd'],
    'multibyte length' => ['string|max:3', 'éàü', 'éàüö'],
    'array min' => ['array|min:1', ['a'], []],
    'array max' => ['array|max:2', ['a', 'b'], ['a', 'b', 'c']],
    'array between' => ['array|between:1,2', ['a', 'b'], ['a', 'b', 'c']],
    'every rule must hold' => ['string|min:3|max:5', 'abcde', 'abcdef'],
    'case-insensitive rule names' => ['EMAIL', 'jane@example.org', 'nope'],
]);

it('accepts exactly the boolean forms Laravel accepts', function (): void {
    $predicate = $this->parser->predicate('boolean');

    foreach ([true, false, 0, 1, '0', '1'] as $value) {
        expect($predicate($value))->toBeTrue(var_export($value, true));
    }
    foreach (['true', 'yes', 2, -1, 1.0] as $value) {
        expect($predicate($value))->toBeFalse(var_export($value, true));
    }
});

it('treats null per the nullable token', function (): void {
    expect($this->parser->predicate('nullable|email')(null))->toBeTrue()
        ->and($this->parser->predicate('email')(null))->toBeFalse()
        ->and($this->parser->predicate('nullable|email')('nope'))->toBeFalse();
});

it('runs the real Laravel validator, enforcing even rules fake() cannot produce', function (): void {
    expect($this->parser->predicate('required')('present'))->toBeTrue()
        ->and($this->parser->predicate('confirmed')('lonely'))->toBeFalse();
});

it('throws on a rule Laravel does not define, rather than silently passing', function (): void {
    expect(fn () => $this->parser->predicate('bogus_rule')('x'))->toThrow(BadMethodCallException::class);
});

it('describes the shape in a human message', function (): void {
    expect($this->parser->message('email'))->toBe('must be a valid email address')
        ->and($this->parser->message('array|min:1'))->toBe('must be an array and must be at least 1')
        ->and($this->parser->message('integer|between:1,5'))->toBe('must be an integer and must be between 1 and 5')
        ->and($this->parser->message('in:a,b|digits:4'))->toBe('must be one of: a, b and must be 4 digits')
        ->and($this->parser->message('string|max:3|size:2'))->toBe('must be a string and must not be greater than 3 and must be 2');
});

it('skips unmodelled rules in the message and falls back when none are left', function (): void {
    expect($this->parser->message('required|email'))->toBe('must be a valid email address')
        ->and($this->parser->message('required'))->toBe('is invalid');
});
