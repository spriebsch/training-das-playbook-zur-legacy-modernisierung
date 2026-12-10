<?php declare(strict_types=1);

namespace spriebsch\filmArchive\AnticorruptionLayer;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use spriebsch\filmArchive\Legacy\LegacyApi;
use spriebsch\filmArchive\NewSystem\Archive;
use spriebsch\filmArchive\NewSystem\ArchiveError;
use spriebsch\filmArchive\NewSystem\ArchiveException;
use spriebsch\filmArchive\NewSystem\FilmCopy;
use spriebsch\filmArchive\NewSystem\FilmFormat;
use spriebsch\filmArchive\NewSystem\LoanPeriod;
use spriebsch\filmArchive\NewSystem\OverdueLoan;
use UnexpectedValueException;

/** @phpstan-import-type CopyRow from LegacyApi */
final readonly class LegacyArchiveAdapter implements Archive
{
    public function __construct(private LegacyApi $legacy)
    {
    }

    public function reserve(string $inventoryNumber, LoanPeriod $period, DateTimeImmutable $asOf): int
    {
        [$status, $number] = $this->legacy->ins([
            $inventoryNumber,
            $this->dateCode($period->firstDay),
            $this->dateCode($period->lastDay),
            $this->dateCode($asOf),
        ]);

        return match ($status) {
            0 => $number > 0 ? $number : throw new UnexpectedValueException('Missing legacy booking number.'),
            -1 => throw new ArchiveException(ArchiveError::UnknownFilmCopy),
            -2 => throw new ArchiveException(ArchiveError::FilmCopyUnavailable),
            default => throw new UnexpectedValueException("Unknown legacy reservation status: $status."),
        };
    }

    public function recordReturn(int $loanNumber, DateTimeImmutable $returnedOn): void
    {
        $status = $this->legacy->ret($loanNumber, $this->dateCode($returnedOn));

        match ($status) {
            0 => null,
            -1 => throw new ArchiveException(ArchiveError::UnknownLoan),
            -2 => throw new ArchiveException(ArchiveError::LoanNotIssued),
            -3 => throw new ArchiveException(ArchiveError::AlreadyReturned),
            -4 => throw new ArchiveException(ArchiveError::ReturnBeforeIssue),
            default => throw new UnexpectedValueException("Unknown legacy return status: $status."),
        };
    }

    public function availableCopies(LoanPeriod $period, DateTimeImmutable $asOf): array
    {
        $rows = $this->legacy->free([
            $this->dateCode($period->firstDay),
            $this->dateCode($period->lastDay),
            $this->dateCode($asOf),
        ]);

        return array_map($this->filmCopy(...), $rows);
    }

    public function overdueLoans(DateTimeImmutable $asOf): array
    {
        $day = $this->dateCode($asOf);
        $snapshotDate = $this->dateFromCode($day);
        $loans = [];

        foreach ($this->legacy->late($day) as [$number, $row, $due]) {
            $dueOn = $this->dateFromCode($due);

            if ($dueOn >= $snapshotDate) {
                throw new UnexpectedValueException("Legacy loan $number is not overdue.");
            }

            $loans[] = new OverdueLoan(
                $number,
                $this->filmCopy($row),
                $dueOn,
                (int) $dueOn->diff($snapshotDate)->format('%a'),
            );
        }

        return $loans;
    }

    /** @param CopyRow $row */
    private function filmCopy(array $row): FilmCopy
    {
        $format = match ($row['f']) {
            1 => FilmFormat::SixteenMillimetre,
            3 => FilmFormat::ThirtyFiveMillimetre,
            default => throw new UnexpectedValueException("Unknown legacy film format: {$row['f']}."),
        };

        return new FilmCopy($row['nr'], $row['txt'], $format);
    }

    private function dateCode(DateTimeImmutable $date): int
    {
        $year = (int) $date->format('Y');

        if ($year < 1 || $year > 9999) {
            throw new InvalidArgumentException('Archive dates require a year from 1 through 9999.');
        }

        return (int) $date->format('Ymd');
    }

    private function dateFromCode(int $code): DateTimeImmutable
    {
        $value = sprintf('%08d', $code);
        $date = DateTimeImmutable::createFromFormat('!Ymd', $value, new DateTimeZone('UTC'));

        if ($code < 10101 || $date === false || $date->format('Ymd') !== $value) {
            throw new UnexpectedValueException("Invalid legacy date: $code.");
        }

        return $date;
    }
}
