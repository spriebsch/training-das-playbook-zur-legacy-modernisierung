<?php declare(strict_types=1);

namespace spriebsch\filmArchive\NewSystem;

use DateTimeImmutable;

final readonly class OverdueLoan
{
    public function __construct(
        public int $loanNumber,
        public FilmCopy $copy,
        public DateTimeImmutable $dueOn,
        public int $daysOverdue,
    ) {
    }
}
