<?php declare(strict_types=1);

namespace spriebsch\filmArchive\NewSystem;

use DateTimeImmutable;

final readonly class ReserveFilmCopy
{
    public function __construct(private Archive $archive)
    {
    }

    public function __invoke(string $inventoryNumber, LoanPeriod $period, DateTimeImmutable $asOf): int
    {
        return $this->archive->reserve($inventoryNumber, $period, $asOf);
    }
}
