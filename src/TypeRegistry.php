<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Closure;
use DateTime;
use DateTimeImmutable;
use Faker\Generator;

/**
 * Faking recipes for types you cannot annotate: built-ins and third-party classes.
 */
final class TypeRegistry
{
    /** @var array<string, Closure(Generator): mixed> */
    private array $map = [];

    public function __construct()
    {
        $this->registerDefaults();
    }

    /** @param Closure(Generator): mixed $factory */
    public function register(string $type, Closure $factory): void
    {
        $this->map[ltrim($type, '\\')] = $factory;
    }

    public function has(string $type): bool
    {
        return isset($this->map[ltrim($type, '\\')]);
    }

    public function make(string $type, Generator $faker): mixed
    {
        return ($this->map[ltrim($type, '\\')])($faker);
    }

    private function registerDefaults(): void
    {
        $this->register(DateTimeImmutable::class, static fn (Generator $f): DateTimeImmutable => DateTimeImmutable::createFromMutable($f->dateTimeBetween('-1 year', '+1 year')));
        $this->register(DateTime::class, static fn (Generator $f): DateTime => $f->dateTimeBetween('-1 year', '+1 year'));

        if (class_exists(CarbonImmutable::class)) {
            $this->register(CarbonImmutable::class, static fn (Generator $f): CarbonImmutable => CarbonImmutable::instance($f->dateTimeBetween('-1 year', '+1 year')));
        }
        if (class_exists(Carbon::class)) {
            $this->register(Carbon::class, static fn (Generator $f): Carbon => Carbon::instance($f->dateTimeBetween('-1 year', '+1 year')));
        }
    }
}
