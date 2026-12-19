<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

/**
 * `Model::factory()`-style builder for DTOs/VOs: states and batches, terminal verb
 * `make()` (never `create` — nothing persists).
 *
 * @template T of object
 */
final class Factory
{
    /** @var array<string, mixed> */
    private array $state = [];

    private int $count = 1;

    private bool $many = false;

    /** @param class-string<T> $class */
    public function __construct(
        private readonly string $class,
        private readonly Resolver $resolver,
    ) {}

    /**
     * @param  array<string, mixed>  $overrides
     * @return self<T>
     */
    public function state(array $overrides): self
    {
        $this->state = array_merge($this->state, $overrides);

        return $this;
    }

    /** @return self<T> */
    public function count(int $count): self
    {
        $this->count = $count;
        $this->many = true;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return T|list<T>
     */
    public function make(array $overrides = []): object|array
    {
        $bag = array_merge($this->state, $overrides);

        if (! $this->many) {
            /** @var T */
            return $this->resolver->resolve($this->class, $bag);
        }

        return array_map(fn (): object => $this->resolver->resolve($this->class, $bag), array_fill(0, $this->count, null));
    }
}
