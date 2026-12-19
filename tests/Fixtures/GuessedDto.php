<?php

declare(strict_types=1);

namespace Splitstack\Shaper\Tests\Fixtures;

use DateTime;
use DateTimeImmutable;

/** No attributes: every field resolves through types, name heuristics, or primitives. */
final class GuessedDto
{
    /** @param array<mixed> $tags */
    public function __construct(
        public readonly string $email,
        public readonly string $created_at,
        public readonly string $user_id,
        public readonly string $website_url,
        public readonly string $phone,
        public readonly string $title,
        public readonly string $birthDate,
        public readonly mixed $backup_email,
        public readonly string $paid,
        public readonly int $id,
        public readonly float $price,
        public readonly bool $active,
        public readonly array $tags,
        public readonly ?int $stock,
        public readonly int|float|null $amount,
        public readonly ?Email $backup,
        public readonly DateTimeImmutable $startsOn,
        public readonly DateTime $legacy,
        public readonly ?DateTimeImmutable $endsOn,
        public readonly Status $status,
    ) {}
}
