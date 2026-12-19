<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

use Closure;
use Faker\Generator;
use Splitstack\Shaper\Contracts\RuleSpecParser;

/**
 * The default {@see RuleSpecParser}: a `#[Shape]` expression is a pipe-delimited
 * Laravel rule string. {@see rules()} hands the tokens straight to the validator;
 * {@see fake()} interprets them into a conforming value. Depends only on Faker, so
 * the whole package runs without Laravel when a custom parser replaces this one.
 */
final class LaravelRuleSpecParser implements RuleSpecParser
{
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
        $t = $this->tokens($expression);
        $nullable = isset($t['nullable']);

        return function (mixed $value) use ($t, $nullable): bool {
            if ($value === null) {
                return $nullable;
            }

            foreach ($t as $name => $args) {
                if (! $this->checkRule($name, $args, $value)) {
                    return false;
                }
            }

            return true;
        };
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

    /** @param list<string> $args */
    private function checkRule(string $name, array $args, mixed $value): bool
    {
        return match ($name) {
            'nullable', 'date_format' => true,
            'string' => is_string($value),
            'integer', 'int' => is_int($value) || (is_string($value) && (bool) preg_match('/^-?\d+$/', $value)),
            'numeric' => is_int($value) || is_float($value) || (is_string($value) && is_numeric($value)),
            'boolean' => is_bool($value) || in_array($value, [0, 1, '0', '1'], true),
            'array' => is_array($value),
            'email' => is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'url' => is_string($value) && filter_var($value, FILTER_VALIDATE_URL) !== false,
            'ip', 'ipv4' => is_string($value) && filter_var($value, FILTER_VALIDATE_IP) !== false,
            'uuid' => is_string($value) && (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value),
            'ulid' => is_string($value) && (bool) preg_match('/^[0-9ABCDEFGHJKMNPQRSTVWXYZ]{26}$/i', $value),
            'date' => is_string($value) && strtotime($value) !== false,
            'alpha_num' => is_string($value) && ctype_alnum($value),
            'digits' => is_string($value) || is_int($value) ? (bool) preg_match('/^\d{'.(int) ($args[0] ?? 0).'}$/', (string) $value) : false,
            'in' => in_array((string) $value, $args, true),
            'min' => $this->size($value) >= (float) ($args[0] ?? 0),
            'max' => $this->size($value) <= (float) ($args[0] ?? 0),
            'size' => $this->size($value) === (float) ($args[0] ?? 0),
            'between' => $this->size($value) >= (float) ($args[0] ?? 0) && $this->size($value) <= (float) ($args[1] ?? 0),
            default => true,
        };
    }

    /**
     * Laravel's notion of size: the number itself for a numeric value, the element
     * count for an array, the character length for a string.
     */
    private function size(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        if (is_array($value)) {
            return (float) count($value);
        }
        if (is_string($value) && is_numeric($value)) {
            return (float) $value;
        }

        return (float) mb_strlen((string) $value);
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
            'digits' => 'must be '.(int) ($args[0] ?? 0).' digits',
            'in' => 'must be one of: '.implode(', ', $args),
            'min' => 'must be at least '.($args[0] ?? 0),
            'max' => 'must not be greater than '.($args[0] ?? 0),
            'size' => 'must be '.($args[0] ?? 0),
            'between' => 'must be between '.($args[0] ?? 0).' and '.($args[1] ?? 0),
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
