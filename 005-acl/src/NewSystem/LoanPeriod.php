<?php declare(strict_types=1);

namespace spriebsch\filmArchive\NewSystem;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class LoanPeriod
{
    public function __construct(
        public DateTimeImmutable $firstDay,
        public DateTimeImmutable $lastDay,
    ) {
        if ($firstDay->format('Y-m-d') > $lastDay->format('Y-m-d')) {
            throw new InvalidArgumentException('The first day must be on or before the last day.');
        }
    }
}
