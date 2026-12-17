<?php

declare(strict_types=1);

use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory as ValidationFactory;
use Splitstack\Shaper\Shaper;
use Splitstack\Shaper\Tests\Fixtures\Email;
use Splitstack\Shaper\Tests\Fixtures\OrderDto;

/** The dual-use contract: data faked from a Shape passes the rules that same Shape yields. */
function validator(): ValidationFactory
{
    return new ValidationFactory(new Translator(new ArrayLoader, 'en'));
}

it('exposes a value object Shape as validation rules', function (): void {
    expect(Shaper::rules(Email::class))->toBe(['value' => ['email']]);
});

it('only exposes rules for annotated parameters', function (): void {
    expect(array_keys(Shaper::rules(OrderDto::class)))
        ->toBe(['code', 'quantity', 'altEmail']);
});

it('fakes data that passes its own extracted rules', function (): void {
    $rules = Shaper::rules(OrderDto::class);

    foreach (range(1, 50) as $_) {
        $order = Shaper::make(OrderDto::class);
        $data = [
            'code' => $order->code,
            'quantity' => $order->quantity,
            'altEmail' => $order->altEmail,
        ];

        expect(validator()->make($data, $rules)->passes())->toBeTrue();
    }
});
