<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

use Closure;
use Faker\Generator;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory as ValidatorFactory;
use Splitstack\Shaper\Contracts\RuleSpecParser;

/**
 * The default {@see RuleSpecParser}: a `#[Shape]` expression is a pipe-delimited
 * Laravel rule string. {@see rules()} hands the tokens straight to the validator and
 * {@see predicate()} runs them through a real `illuminate/validation` validator.
 * {@see fake()} interprets them into a conforming value, the one job Laravel
 * has no API for. Swap it via `Shaper::using()`
 * for a dialect with no Laravel coupling.
 */
final class LaravelRuleSpecParser implements RuleSpecParser
{
    private ?ValidatorFactory $validators = null;

    public function fake(string $expression, Generator $faker): mixed
    {
        return $this->generate($this->tokens($expression), $faker);
    }

    /** @return list<string> */
    public function rules(string $expression, bool $nullable = false): array
    {
        $rules = array_values(array_filter(
            array_map('trim', explode('|', $expression)),
            static fn (string $rule): bool => $rule !== '',
        ));

        if ($nullable && ! in_array('nullable', $rules, true)) {
            array_unshift($rules, 'nullable');
        }

        return $rules;
    }

    public function predicate(string $expression): Closure
    {
        $validators = $this->validators();

        return static fn (mixed $value): bool => $validators
            ->make(['value' => $value], ['value' => $expression])
            ->passes();
    }

    public function message(string $expression): string
    {
        $phrases = [];
        foreach ($this->tokens($expression) as $name => $args) {
            $phrase = $this->phrase($name, $args);
            if ($phrase !== null) {
                $phrases[] = $phrase;
            }
        }

        return $phrases === [] ? 'is invalid' : implode(' and ', $phrases);
    }

    /** A real Laravel validator, translator-backed and cached for reuse. */
    private function validators(): ValidatorFactory
    {
        return $this->validators ??= new ValidatorFactory(new Translator(new ArrayLoader, 'en'));
    }

    /** @param list<string> $args */
    private function phrase(string $name, array $args): ?string
    {
        return match ($name) {
            'string' => 'must be a string',
            'integer', 'int' => 'must be an integer',
            'numeric' => 'must be numeric',
            'boolean' => 'must be true or false',
            'array' => 'must be an array',
            'email' => 'must be a valid email address',
            'url' => 'must be a valid URL',
            'ip', 'ipv4' => 'must be a valid IP address',
            'uuid' => 'must be a valid UUID',
            'ulid' => 'must be a valid ULID',
            'date', 'date_format' => 'must be a valid date',
            'alpha_num' => 'must be alphanumeric',
            'digits' => sprintf('must be %s digits', $args[0] ?? 0),
            'in' => 'must be one of: '.implode(', ', $args),
            'min' => 'must be at least '.($args[0] ?? 0),
            'max' => 'must not be greater than '.($args[0] ?? 0),
            'size' => 'must be '.($args[0] ?? 0),
            'between' => sprintf('must be between %s and %s', $args[0] ?? 0, $args[1] ?? 0),
            default => null,
        };
    }

    /** @return array<string, list<string>> token name => its arguments */
    private function tokens(string $expression): array
    {
        $tokens = [];
        foreach (explode('|', $expression) as $rule) {
            $rule = trim($rule);
            if ($rule === '') {
                continue;
            }
            [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
            $tokens[strtolower($name)] = $arg === null ? [] : array_map('trim', explode(',', $arg));
        }

        return $tokens;
    }

    /** @param array<string, list<string>> $t */
    private function generate(array $t, Generator $faker): mixed
    {
        if (isset($t['in'])) {
            return $faker->randomElement($t['in']);
        }
        if (isset($t['boolean'])) {
            return $faker->boolean();
        }
        if (isset($t['email'])) {
            return $faker->safeEmail();
        }
        if (isset($t['uuid'])) {
            return $faker->uuid();
        }
        if (isset($t['ulid'])) {
            // A ULID's 48-bit timestamp caps its first character at 7.
            return $faker->regexify('[0-7][0-9ABCDEFGHJKMNPQRSTVWXYZ]{25}');
        }
        if (isset($t['url'])) {
            return $faker->url();
        }
        if (isset($t['ip']) || isset($t['ipv4'])) {
            return $faker->ipv4();
        }
        if (isset($t['date']) || isset($t['date_format'])) {
            return $faker->dateTimeBetween('-1 year', '+1 year')->format($t['date_format'][0] ?? 'Y-m-d');
        }
        if (isset($t['array'])) {
            return $this->fakeArray($t, $faker);
        }
        if (isset($t['digits'])) {
            // No leading zero, so the value also passes `integer`.
            return $faker->numerify('%'.str_repeat('#', max(0, (int) $t['digits'][0] - 1)));
        }
        if ($this->isNumeric($t)) {
            return $this->fakeNumber($t, $faker);
        }

        return $this->fakeString($t, $faker);
    }

    /** @param array<string, list<string>> $t */
    private function isNumeric(array $t): bool
    {
        return (bool) array_intersect(['integer', 'int', 'numeric'], array_keys($t));
    }

    /**
     * The `between`/`size`/`min`/`max` bounds as numbers. An absent `min` defaults
     * to 1, lowered to `max` when that is smaller; an absent `max` is `min + $span`.
     *
     * @param  array<string, list<string>>  $t
     * @return array{float, float}
     */
    private function bounds(array $t, int $span): array
    {
        if (isset($t['between'])) {
            return [(float) $t['between'][0], (float) $t['between'][1]];
        }
        if (isset($t['size'])) {
            return [(float) $t['size'][0], (float) $t['size'][0]];
        }

        $max = isset($t['max']) ? (float) $t['max'][0] : null;
        $min = isset($t['min']) ? (float) $t['min'][0] : min(1.0, $max ?? 1.0);

        return [$min, max($min, $max ?? $min + $span)];
    }

    /** @param array<string, list<string>> $t */
    private function fakeNumber(array $t, Generator $faker): int|float
    {
        [$min, $max] = $this->bounds($t, 1000);

        if (isset($t['numeric']) && (floor($min) !== $min || floor($max) !== $max)) {
            // Round to the bounds' own precision so rounding cannot leave the range.
            $decimals = max(array_map(
                static fn (float $bound): int => strlen((string) strrchr((string) $bound, '.')) - 1,
                [$min, $max],
            ));

            return $faker->randomFloat($decimals, $min, $max);
        }

        return $faker->numberBetween((int) ceil($min), (int) floor($max));
    }

    /**
     * @param  array<string, list<string>>  $t
     * @return list<string>
     */
    private function fakeArray(array $t, Generator $faker): array
    {
        [$min, $max] = $this->bounds($t, 2);
        $count = $faker->numberBetween(max(0, (int) $min), max(0, (int) $max));

        return array_map(static fn (): string => $faker->word(), array_fill(0, $count, null));
    }

    /** @param array<string, list<string>> $t */
    private function fakeString(array $t, Generator $faker): string
    {
        [$min, $max] = $this->bounds($t, 15);
        $length = $faker->numberBetween(max(1, (int) $min), max(1, (int) $max));

        if (isset($t['alpha_num'])) {
            return $faker->bothify(str_repeat('?', $length));
        }

        return $faker->lexify(str_repeat('?', $length));
    }
}
