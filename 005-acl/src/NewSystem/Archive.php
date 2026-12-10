<?php declare(strict_types=1);

namespace spriebsch\filmArchive\NewSystem;

use DateTimeImmutable;

interface Archive
{
    public function reserve(string $inventoryNumber, LoanPeriod $period, DateTimeImmutable $asOf): int;

    public function recordReturn(int $loanNumber, DateTimeImmutable $returnedOn): void;

    /** @return list<FilmCopy> */
    public function availableCopies(LoanPeriod $period, DateTimeImmutable $asOf): array;

    /** @return list<OverdueLoan> */
    public function overdueLoans(DateTimeImmutable $asOf): array;
}
