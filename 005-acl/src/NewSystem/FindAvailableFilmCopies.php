<?php declare(strict_types=1);

namespace spriebsch\filmArchive\NewSystem;

use DateTimeImmutable;

final readonly class FindAvailableFilmCopies
{
    public function __construct(private Archive $archive)
    {
    }

    /** @return list<FilmCopy> */
    public function __invoke(LoanPeriod $period, DateTimeImmutable $asOf): array
    {
        return $this->archive->availableCopies($period, $asOf);
    }
}
