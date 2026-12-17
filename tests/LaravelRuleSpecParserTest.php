<?php

declare(strict_types=1);

use Faker\Factory as FakerFactory;
use Splitstack\Shaper\LaravelRuleSpecParser;

beforeEach(function (): void {
    $this->parser = new LaravelRuleSpecParser;
    $this->faker = FakerFactory::create();
});

it('passes rules straight through', function (): void {
    expect($this->parser->rules('string|min:1|max:3'))->toBe(['string', 'min:1', 'max:3']);
});

it('prepends nullable when the field is optional', function (): void {
    expect($this->parser->rules('email', nullable: true))->toBe(['nullable', 'email']);
});

it('fakes a valid email', function (): void {
    expect($this->parser->fake('email', $this->faker))->toContain('@');
});

it('fakes an integer within the given range', function (): void {
    foreach (range(1, 50) as $_) {
        $value = $this->parser->fake('integer|between:3,7', $this->faker);
        expect($value)->toBeInt()->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(7);
    }
});

it('fakes a string within the length bounds', function (): void {
    foreach (range(1, 50) as $_) {
        $value = $this->parser->fake('string|min:4|max:6', $this->faker);
        expect(strlen($value))->toBeGreaterThanOrEqual(4)->toBeLessThanOrEqual(6);
    }
});

it('fakes a member of an in: set', function (): void {
    foreach (range(1, 20) as $_) {
        expect($this->parser->fake('in:a,b,c', $this->faker))->toBeIn(['a', 'b', 'c']);
    }
});
