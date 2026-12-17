<?php

declare(strict_types=1);

namespace Splitstack\Shaper;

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
            return $faker->regexify('[0-9ABCDEFGHJKMNPQRSTVWXYZ]{26}');
        }
        if (isset($t['url'])) {
            return $faker->url();
        }
        if (isset($t['ip']) || isset($t['ipv4'])) {
            return $faker->ipv4();
        }
        if (isset($t['date']) || isset($t['date_format'])) {
            return $faker->dateTimeBetween('-1 year', '+1 year')->format('Y-m-d');
        }
        if ($this->isNumeric($t)) {
            [$min, $max] = $this->intBounds($t);

            return $faker->numberBetween($min, $max);
        }

        return $this->fakeString($t, $faker);
    }

    /** @param array<string, list<string>> $t */
    private function isNumeric(array $t): bool
    {
        return (bool) array_intersect(['integer', 'int', 'numeric', 'digits'], array_keys($t));
    }

    /**
     * @param  array<string, list<string>>  $t
     * @return array{int, int}
     */
    private function intBounds(array $t): array
    {
        if (isset($t['between'])) {
            return [(int) $t['between'][0], (int) $t['between'][1]];
        }
        if (isset($t['size'])) {
            return [(int) $t['size'][0], (int) $t['size'][0]];
        }

        $min = isset($t['min']) ? (int) $t['min'][0] : 1;
        $max = isset($t['max']) ? (int) $t['max'][0] : $min + 1000;

        return [$min, max($min, $max)];
    }

    /** @param array<string, list<string>> $t */
    private function fakeString(array $t, Generator $faker): string
    {
        if (isset($t['size'])) {
            $min = $max = (int) $t['size'][0];
        } else {
            $min = isset($t['min']) ? (int) $t['min'][0] : 1;
            $max = isset($t['max']) ? (int) $t['max'][0] : max($min, 16);
        }

        $length = $faker->numberBetween(max(1, $min), max(1, $max));

        if (isset($t['alpha_num'])) {
            return $faker->bothify(str_repeat('?', $length));
        }

        return $faker->lexify(str_repeat('?', $length));
    }
}
