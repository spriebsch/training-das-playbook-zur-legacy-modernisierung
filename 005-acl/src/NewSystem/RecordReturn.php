<?php declare(strict_types=1);

namespace spriebsch\filmArchive\NewSystem;

use DateTimeImmutable;

final readonly class RecordReturn
{
    public function __construct(private Archive $archive)
    {
    }

    public function __invoke(int $loanNumber, DateTimeImmutable $returnedOn): void
    {
        $this->archive->recordReturn($loanNumber, $returnedOn);
    }
}
