<?php

declare(strict_types=1);

use Splitstack\Shaper\Contracts\RulesItself;
use Splitstack\Shaper\Shaper;
use Splitstack\Shaper\Tests\Fixtures\RulefulDto;

function ruleful(): RulefulDto
{
    return new RulefulDto('id', 'code', 3, null);
}

it('exposes its own #[Shape] rules through the trait', function (): void {
    expect(ruleful()->rules())->toBe([
        'code' => ['string', 'min:3', 'max:10'],
        'quantity' => ['integer', 'between:1,5'],
        'altEmail' => ['nullable', 'email'],
    ]);
});

it('only lists annotated parameters', function (): void {
    expect(array_keys(ruleful()->rules()))->toBe(['code', 'quantity', 'altEmail']);
});

it('prepends nullable for an optional shape', function (): void {
    expect(ruleful()->rules()['altEmail'])->toBe(['nullable', 'email']);
});

it('matches Shaper::rules for the same class', function (): void {
    expect(ruleful()->rules())->toBe(Shaper::rules(RulefulDto::class));
});

it('satisfies the RulesItself contract', function (): void {
    expect(ruleful())->toBeInstanceOf(RulesItself::class);
});
