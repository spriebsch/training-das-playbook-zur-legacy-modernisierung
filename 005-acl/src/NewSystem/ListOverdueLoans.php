<?php declare(strict_types=1);

namespace spriebsch\filmArchive\NewSystem;

use DateTimeImmutable;

final readonly class ListOverdueLoans
{
    public function __construct(private Archive $archive)
    {
    }

    /** @return list<OverdueLoan> */
    public function __invoke(DateTimeImmutable $asOf): array
    {
        return $this->archive->overdueLoans($asOf);
    }
}
