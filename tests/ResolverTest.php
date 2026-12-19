<?php

declare(strict_types=1);

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Faker\Factory as FakerFactory;
use Faker\Generator;
use Splitstack\Shaper\LaravelRuleSpecParser;
use Splitstack\Shaper\Resolver;
use Splitstack\Shaper\Shaper;
use Splitstack\Shaper\Tests\Fixtures\Booking;
use Splitstack\Shaper\Tests\Fixtures\DateRange;
use Splitstack\Shaper\Tests\Fixtures\EdgeShapes;
use Splitstack\Shaper\Tests\Fixtures\Email;
use Splitstack\Shaper\Tests\Fixtures\GuessedDto;
use Splitstack\Shaper\Tests\Fixtures\NoConstructor;
use Splitstack\Shaper\Tests\Fixtures\OrderDto;
use Splitstack\Shaper\Tests\Fixtures\Status;
use Splitstack\Shaper\TypeRegistry;

const UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

it('fakes a value object valid through its inner Shape', function (): void {
    $email = Shaper::make(Email::class);

    expect($email)->toBeInstanceOf(Email::class)
        ->and(filter_var($email->value, FILTER_VALIDATE_EMAIL))->not->toBeFalse();
});

it('assembles a composed DTO', function (): void {
    $order = Shaper::make(OrderDto::class);

    expect($order)->toBeInstanceOf(OrderDto::class)
        ->and($order->id)->toMatch(UUID)
        ->and($order->email)->toBeInstanceOf(Email::class)
        ->and($order->status)->toBeInstanceOf(Status::class)
        ->and($order->quantity)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(5)
        ->and(strlen($order->code))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(10)
        ->and($order->altEmail)->toBeNull();
});

it('guesses string fields from their names', function (): void {
    $dto = Shaper::make(GuessedDto::class);

    expect(filter_var($dto->email, FILTER_VALIDATE_EMAIL))->not->toBeFalse()
        ->and($dto->created_at)->toMatch('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/')
        ->and($dto->birthDate)->toMatch('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/')
        ->and(filter_var($dto->backup_email, FILTER_VALIDATE_EMAIL))->not->toBeFalse()
        ->and($dto->user_id)->toMatch(UUID)
        ->and(filter_var($dto->website_url, FILTER_VALIDATE_URL))->not->toBeFalse()
        ->and($dto->phone)->toMatch('/\d/')
        ->and(str_word_count($dto->title))->toBe(2);
});

it('only guesses from a name that matches as a whole word', function (): void {
    // "paid" ends in "id" but is not an id: it falls through to the primitive.
    expect(Shaper::make(GuessedDto::class)->paid)->not->toMatch(UUID)
        ->and(str_word_count(Shaper::make(GuessedDto::class)->paid))->toBe(3);
});

it('never hands a name guess to a non-string parameter', function (): void {
    // `int $id` matches the id heuristic, which yields a uuid string.
    expect(Shaper::make(GuessedDto::class)->id)->toBeInt();
});

it('falls back to the parameter type for primitives', function (): void {
    $dto = Shaper::make(GuessedDto::class);

    expect($dto->price)->toBeFloat()
        ->and($dto->active)->toBeBool()
        ->and($dto->tags)->toBe([])
        ->and($dto->stock)->toBeInt()
        ->and(is_int($dto->amount) || is_float($dto->amount))->toBeTrue();
});

it('fakes nullable classes and registered date types', function (): void {
    $dto = Shaper::make(GuessedDto::class);

    expect($dto->backup)->toBeInstanceOf(Email::class)
        ->and($dto->startsOn)->toBeInstanceOf(DateTimeImmutable::class)
        ->and($dto->legacy)->toBeInstanceOf(DateTime::class)
        ->and($dto->endsOn)->toBeInstanceOf(DateTimeImmutable::class);
});

it('reaches every enum case', function (): void {
    $seen = [];
    foreach (range(1, 100) as $_) {
        $seen[Shaper::make(OrderDto::class)->status->value] = true;
    }

    expect(array_keys($seen))->toEqualCanonicalizing(array_column(Status::cases(), 'value'));
});

it('fakes a ShapeList as N independent nested instances', function (): void {
    $order = Shaper::make(OrderDto::class);

    expect($order->cc)->toHaveCount(2)->toContainOnlyInstancesOf(Email::class)
        ->and(array_is_list($order->cc))->toBeTrue()
        ->and($order->cc[0])->not->toBe($order->cc[1]);
});

it('fakes a ShapeList of 0 as empty and defaults to 3', function (): void {
    $edge = Shaper::make(EdgeShapes::class);

    expect($edge->none)->toBe([])
        ->and($edge->defaultCount)->toHaveCount(3);
});

it('never nulls at optional 0, always nulls at 1, and does both in between', function (): void {
    $seen = ['null' => false, 'value' => false];
    foreach (range(1, 100) as $_) {
        $edge = Shaper::make(EdgeShapes::class, ['letter' => 'a']);
        expect($edge->never)->not->toBeNull();
        $seen[$edge->sometimes === null ? 'null' : 'value'] = true;
    }

    expect($seen)->toBe(['null' => true, 'value' => true])
        ->and(Shaper::make(OrderDto::class)->altEmail)->toBeNull();
});

it('never repeats a unique value and fails loudly once the pool runs dry', function (): void {
    $letters = array_map(fn (): string => Shaper::make(EdgeShapes::class)->letter, range(1, 3));

    expect($letters)->toEqualCanonicalizing(['a', 'b', 'c'])
        ->and(fn () => Shaper::make(EdgeShapes::class))->toThrow(OverflowException::class, "#[Shape('in:a,b,c')]");
});

it('forgets unique values on reseed', function (): void {
    Shaper::factory(EdgeShapes::class)->count(3)->make();
    Shaper::seed(null);

    expect(Shaper::make(EdgeShapes::class)->letter)->toBeIn(['a', 'b', 'c']);
});

it('lets overrides win over every other layer', function (): void {
    $order = Shaper::make(OrderDto::class, ['code' => 'FIXED', 'quantity' => 99, 'id' => 'x', 'altEmail' => 'a@b.co', 'cc' => []]);

    expect($order->code)->toBe('FIXED')
        ->and($order->quantity)->toBe(99)
        ->and($order->id)->toBe('x')
        ->and($order->altEmail)->toBe('a@b.co')
        ->and($order->cc)->toBe([]);
});

it('accepts null as an override rather than treating it as absent', function (): void {
    expect(Shaper::make(GuessedDto::class, ['backup' => null])->backup)->toBeNull();
});

it('keeps a ShapeUsing recipe invariant on every draw', function (): void {
    foreach (range(1, 50) as $_) {
        $range = Shaper::make(DateRange::class);
        expect($range->checkIn)->toMatch('/^\d{4}-\d{2}-\d{2}$/')
            ->and($range->checkIn <= $range->checkOut)->toBeTrue();
    }
});

it('lets overrides win over the recipe', function (): void {
    expect(Shaper::make(DateRange::class, ['checkIn' => '1999-01-01'])->checkIn)->toBe('1999-01-01');
});

it('resolves fields the recipe leaves out per field', function (): void {
    $booking = Shaper::make(Booking::class);

    expect($booking->room)->toMatch('/^suite-\d$/')
        ->and($booking->guests)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(4);
});

it('instantiates a class without a constructor', function (): void {
    expect(Shaper::make(NoConstructor::class))->toEqual(new NoConstructor)
        ->and(Shaper::rules(NoConstructor::class))->toBe([]);
});

it('fakes a type registered on the registry, with or without a leading backslash', function (): void {
    $types = new TypeRegistry;
    $types->register('\\'.Email::class, fn (Generator $f): Email => new Email('registered@example.org'));
    $resolver = new Resolver(FakerFactory::create(), new LaravelRuleSpecParser, $types);

    expect($types->has(Email::class))->toBeTrue()
        ->and($types->has('\\'.Email::class))->toBeTrue()
        ->and($types->make('\\'.Email::class, FakerFactory::create()))->toBeInstanceOf(Email::class)
        ->and($resolver->resolve(OrderDto::class)->email->value)->toBe('registered@example.org');
});

it('registers Carbon types out of the box when Carbon is installed', function (): void {
    $types = new TypeRegistry;
    $faker = FakerFactory::create();

    expect($types->make(Carbon::class, $faker))->toBeInstanceOf(Carbon::class)
        ->and($types->make(CarbonImmutable::class, $faker))->toBeInstanceOf(CarbonImmutable::class);
});

it('builds single objects, batches and states through the factory', function (): void {
    $one = Shaper::factory(OrderDto::class)->make();
    $orders = Shaper::factory(OrderDto::class)->state(['code' => 'ABC'])->count(3)->make();

    expect($one)->toBeInstanceOf(OrderDto::class)
        ->and($orders)->toHaveCount(3)->toContainOnlyInstancesOf(OrderDto::class)
        ->and(array_is_list($orders))->toBeTrue()
        ->and(array_column($orders, 'code'))->toBe(['ABC', 'ABC', 'ABC'])
        ->and(array_unique(array_column($orders, 'id')))->toHaveCount(3);
});

it('returns a list for count(1) and an empty list for count(0)', function (): void {
    expect(Shaper::factory(OrderDto::class)->count(1)->make())->toBeArray()->toHaveCount(1)
        ->and(Shaper::factory(OrderDto::class)->count(0)->make())->toBe([]);
});

it('merges states in order, then lets make() overrides win', function (): void {
    $order = Shaper::factory(OrderDto::class)
        ->state(['code' => 'FIRST', 'quantity' => 1])
        ->state(['code' => 'SECOND'])
        ->make(['quantity' => 9]);

    expect($order->code)->toBe('SECOND')
        ->and($order->quantity)->toBe(9);
});

it('is reproducible when seeded, and differs across seeds', function (): void {
    Shaper::seed(1234);
    $a = Shaper::make(OrderDto::class);
    Shaper::seed(1234);
    $b = Shaper::make(OrderDto::class);
    Shaper::seed(4321);
    $c = Shaper::make(OrderDto::class);

    expect($a)->toEqual($b)
        ->and($a)->not->toEqual($c);
});

it('stays reproducible when the cycle collector frees a dead Faker mid-fixture', function (): void {
    Shaper::seed(1234);
    $a = Shaper::make(OrderDto::class);

    // A dropped Faker sits in a reference cycle until the collector runs, and its
    // destructor then reseeds PHP's global generator at random.
    FakerFactory::create();
    Shaper::seed(1234);
    gc_collect_cycles();

    expect(Shaper::make(OrderDto::class))->toEqual($a);
});

it('stays reproducible when the parser is swapped after seeding', function (): void {
    Shaper::seed(1234);
    $a = Shaper::make(OrderDto::class);
    Shaper::seed(1234);
    Shaper::using(new LaravelRuleSpecParser);

    expect(Shaper::make(OrderDto::class))->toEqual($a);
});
