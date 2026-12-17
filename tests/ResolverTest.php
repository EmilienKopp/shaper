<?php

declare(strict_types=1);

use Splitstack\Shaper\Shaper;
use Splitstack\Shaper\Tests\Fixtures\DateRange;
use Splitstack\Shaper\Tests\Fixtures\Email;
use Splitstack\Shaper\Tests\Fixtures\OrderDto;
use Splitstack\Shaper\Tests\Fixtures\Status;

it('fakes a value object valid through its inner Shape', function (): void {
    expect(Shaper::make(Email::class))->toBeInstanceOf(Email::class)
        ->and(Shaper::make(Email::class)->value)->toContain('@');
});

it('assembles a composed DTO', function (): void {
    $order = Shaper::make(OrderDto::class);

    expect($order)->toBeInstanceOf(OrderDto::class)
        ->and($order->email)->toBeInstanceOf(Email::class)
        ->and($order->status)->toBeInstanceOf(Status::class)
        ->and($order->quantity)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(5)
        ->and(strlen($order->code))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(10);
});

it('fakes a ShapeList as N nested instances', function (): void {
    $order = Shaper::make(OrderDto::class);

    expect($order->cc)->toHaveCount(2)
        ->and($order->cc[0])->toBeInstanceOf(Email::class);
});

it('guesses an id via the name heuristic as a uuid', function (): void {
    expect(Shaper::make(OrderDto::class)->id)->toMatch('/^[0-9a-f-]{36}$/');
});

it('honours an optional probability of 1 as null', function (): void {
    expect(Shaper::make(OrderDto::class)->altEmail)->toBeNull();
});

it('lets overrides win over every other layer', function (): void {
    $order = Shaper::make(OrderDto::class, ['code' => 'FIXED', 'quantity' => 99]);

    expect($order->code)->toBe('FIXED')
        ->and($order->quantity)->toBe(99);
});

it('fakes a whole object through a class-level ShapeUsing recipe', function (): void {
    $range = Shaper::make(DateRange::class);

    expect(strtotime($range->checkIn))->toBeLessThanOrEqual(strtotime($range->checkOut));
});

it('builds batches and states through the factory', function (): void {
    $orders = Shaper::factory(OrderDto::class)->state(['code' => 'ABC'])->count(3)->make();

    expect($orders)->toHaveCount(3)
        ->and($orders[0]->code)->toBe('ABC')
        ->and($orders[2]->code)->toBe('ABC');
});

it('is reproducible when seeded', function (): void {
    Shaper::seed(1234);
    $a = Shaper::make(OrderDto::class);
    Shaper::seed(1234);
    $b = Shaper::make(OrderDto::class);

    expect($a->code)->toBe($b->code)
        ->and($a->email->value)->toBe($b->email->value);

    Shaper::seed(null);
});
