<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

/**
 * @template T of object
 */
final class Builder
{
    /** @var array<string, mixed> */
    private array $state = [];

    private int $count = 1;

    private array $instances = [];

    private array $bag = [];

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

        return $this;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public function with(array $overrides = []): self
    {
        $this->bag = array_merge($this->state, $overrides);

        return $this;
    }

    public function make()
    {
        for ($i = 0; $this->count > $i; $i++) {
            /** @var T */
            $this->instances[] = $this->resolver->resolve($this->class, $this->bag);
        }
    }
}
