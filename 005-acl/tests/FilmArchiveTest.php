<?php declare(strict_types=1);

namespace spriebsch\filmArchive;

use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use spriebsch\filmArchive\AnticorruptionLayer\LegacyArchiveAdapter;
use spriebsch\filmArchive\Legacy\LegacyArchive;
use spriebsch\filmArchive\NewSystem\ArchiveError;
use spriebsch\filmArchive\NewSystem\ArchiveException;
use spriebsch\filmArchive\NewSystem\FilmCopy;
use spriebsch\filmArchive\NewSystem\FindAvailableFilmCopies;
use spriebsch\filmArchive\NewSystem\ListOverdueLoans;
use spriebsch\filmArchive\NewSystem\LoanPeriod;
use spriebsch\filmArchive\NewSystem\OverdueLoan;
use spriebsch\filmArchive\NewSystem\RecordReturn;
use spriebsch\filmArchive\NewSystem\ReserveFilmCopy;

#[CoversClass(LegacyArchive::class)]
#[CoversClass(LegacyArchiveAdapter::class)]
#[CoversClass(ArchiveException::class)]
#[CoversClass(FilmCopy::class)]
#[CoversClass(FindAvailableFilmCopies::class)]
#[CoversClass(ListOverdueLoans::class)]
#[CoversClass(LoanPeriod::class)]
#[CoversClass(OverdueLoan::class)]
#[CoversClass(RecordReturn::class)]
#[CoversClass(ReserveFilmCopy::class)]
final class FilmArchiveTest extends TestCase
{
    public function testTheLegacyApplicationCanReadANewReservation(): void
    {
        $legacy = LegacyArchive::sample();
        $archive = new LegacyArchiveAdapter($legacy);
        $reserve = new ReserveFilmCopy($archive);
        $available = new FindAvailableFilmCopies($archive);
        $overdue = new ListOverdueLoans($archive);
        $today = new DateTimeImmutable('2026-05-06');
        $screening = new LoanPeriod(new DateTimeImmutable('2026-05-08'), new DateTimeImmutable('2026-05-09'));

        $this->assertSame(['F-017'], array_column($available($screening, $today), 'inventoryNumber'));

        $number = $reserve('F-017', $screening, $today);

        $this->assertSame(['F-017', 20260508, 20260509, 4, 0], $legacy->read($number));
        $this->assertSame([], $available($screening, $today));
        $this->assertSame([41], array_column($overdue(new DateTimeImmutable('2026-05-10')), 'loanNumber'));
    }

    #[DataProvider('reservationConflicts')]
    public function testLegacyRejectsUnavailableOrUnknownCopies(
        string $copy,
        string $day,
        ArchiveError $expectedReason,
    ): void {
        $archive = new LegacyArchiveAdapter(LegacyArchive::sample());
        $reserve = new ReserveFilmCopy($archive);
        $today = new DateTimeImmutable('2026-05-06');
        $reserve('F-017', new LoanPeriod(new DateTimeImmutable('2026-05-08'), new DateTimeImmutable('2026-05-09')), $today);
        $requestedDay = new DateTimeImmutable($day);

        $this->expectExceptionObject(new ArchiveException($expectedReason));

        $reserve($copy, new LoanPeriod($requestedDay, $requestedDay), $today);
    }

    /** @return array<string, array{string, string, ArchiveError}> */
    public static function reservationConflicts(): array
    {
        return [
            'unknown film copy' => ['F-999', '2026-05-08', ArchiveError::UnknownFilmCopy],
            'first day of an existing reservation' => ['F-017', '2026-05-08', ArchiveError::FilmCopyUnavailable],
            'last day of an existing reservation' => ['F-017', '2026-05-09', ArchiveError::FilmCopyUnavailable],
            'overdue loan with no return date' => ['F-023', '2026-06-01', ArchiveError::FilmCopyUnavailable],
        ];
    }

    public function testARecordedReturnChangesBothQueries(): void
    {
        $legacy = LegacyArchive::sample();
        $archive = new LegacyArchiveAdapter($legacy);
        $recordReturn = new RecordReturn($archive);
        $available = new FindAvailableFilmCopies($archive);
        $overdue = new ListOverdueLoans($archive);
        $dueDay = new DateTimeImmutable('2026-05-04');
        $returnDay = new DateTimeImmutable('2026-05-05');
        $nextDay = new DateTimeImmutable('2026-05-06');

        $this->assertSame([], $overdue($dueDay));
        $this->assertSame([1], array_column($overdue($returnDay), 'daysOverdue'));
        $this->assertSame(['F-017'], array_column($available(new LoanPeriod($nextDay, $nextDay), $returnDay), 'inventoryNumber'));

        $recordReturn(41, $returnDay);

        $this->assertSame(['F-023', 20260501, 20260504, 9, 20260505], $legacy->read(41));
        $this->assertSame([], $overdue($returnDay));
        $this->assertSame(['F-017'], array_column($available(new LoanPeriod($returnDay, $returnDay), $returnDay), 'inventoryNumber'));
        $this->assertSame(['F-017', 'F-023'], array_column($available(new LoanPeriod($nextDay, $nextDay), $returnDay), 'inventoryNumber'));

        $this->expectExceptionObject(new ArchiveException(ArchiveError::AlreadyReturned));

        $recordReturn(41, $nextDay);
    }

    public function testAnUnissuedReservationCannotBeReturned(): void
    {
        $archive = new LegacyArchiveAdapter(LegacyArchive::sample());
        $reserve = new ReserveFilmCopy($archive);
        $recordReturn = new RecordReturn($archive);
        $day = new DateTimeImmutable('2026-05-08');
        $number = $reserve('F-017', new LoanPeriod($day, $day), $day);

        $this->expectExceptionObject(new ArchiveException(ArchiveError::LoanNotIssued));

        $recordReturn($number, $day);
    }

    public function testAReversedLoanPeriodIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LoanPeriod(new DateTimeImmutable('2026-05-09'), new DateTimeImmutable('2026-05-08'));
    }
}
