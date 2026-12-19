<?php

declare(strict_types=1);

use Faker\Factory as FakerFactory;
use Splitstack\Shaper\LaravelRuleSpecParser;
use Splitstack\Shaper\Shaper;
use Splitstack\Shaper\Tests\Fixtures\Email;
use Splitstack\Shaper\Tests\Fixtures\OrderDto;
use Splitstack\Shaper\Tests\Fixtures\RulefulDto;

/** The dual-use contract: data faked from a Shape passes the rules that same Shape yields. */
it('fakes values that pass Laravel and the predicate for every supported rule', function (string $expression): void {
    $parser = new LaravelRuleSpecParser;
    $faker = FakerFactory::create();
    $rules = ['field' => $parser->rules($expression)];
    $predicate = $parser->predicate($expression);

    foreach (range(1, 100) as $_) {
        $value = $parser->fake($expression, $faker);
        $validation = validator()->make(['field' => $value], $rules);

        expect($validation->passes())->toBeTrue(var_export($value, true).' fails '.json_encode($validation->errors()->all()))
            ->and($predicate($value))->toBeTrue(var_export($value, true).' fails the predicate');
    }
})->with([
    'email',
    'uuid',
    'ulid',
    'url',
    'ip',
    'ipv4',
    'boolean',
    'date',
    'date_format:Y-m-d',
    'date_format:d/m/Y H:i',
    'in:a,b,c',
    'in:1,2,3|integer',
    'integer',
    'int',
    'numeric',
    'integer|between:1,5',
    'integer|size:7',
    'integer|min:5',
    'integer|max:0',
    'integer|min:-10|max:-5',
    'numeric|min:10',
    'numeric|between:0.5,0.9',
    'numeric|between:0.25,0.75',
    'numeric|between:0.5,0.55',
    'numeric|between:0.15,0.2',
    'digits:1',
    'digits:4',
    'integer|digits:2',
    'string',
    'string|min:3|max:10',
    'string|size:8',
    'string|between:3,5',
    'string|max:1',
    'string|min:40',
    'string|max:255',
    'min:2|max:4',
    'alpha_num|size:12',
    'string|alpha_num|min:20',
    'array',
    'array|min:1',
    'array|min:5',
    'array|between:2,4',
    'array|size:0',
    'array|max:0',
    'required|email',
    'nullable|email',
    ' string | min:3 || max:5 ',
]);

it('exposes a value object Shape as validation rules', function (): void {
    expect(Shaper::rules(Email::class))->toBe(['value' => ['email']]);
});

it('only exposes rules for #[Shape] parameters', function (): void {
    // email (nested VO), status (enum), cc (ShapeList) get no rule.
    expect(Shaper::rules(OrderDto::class))->toBe([
        'id' => ['uuid'],
        'code' => ['string', 'min:3', 'max:10'],
        'quantity' => ['integer', 'between:1,5'],
        'altEmail' => ['nullable', 'email'],
    ]);
});

it('fakes DTOs that pass their own extracted rules, null or not', function (): void {
    $rules = Shaper::rules(RulefulDto::class);
    $seen = ['null' => false, 'email' => false];

    foreach (range(1, 100) as $_) {
        $dto = Shaper::make(RulefulDto::class);
        $data = ['code' => $dto->code, 'quantity' => $dto->quantity, 'altEmail' => $dto->altEmail];
        $seen[$dto->altEmail === null ? 'null' : 'email'] = true;

        expect(validator()->make($data, $rules)->passes())->toBeTrue(json_encode($data));
    }

    // Both branches of the optional field went through the validator.
    expect($seen)->toBe(['null' => true, 'email' => true]);
});
