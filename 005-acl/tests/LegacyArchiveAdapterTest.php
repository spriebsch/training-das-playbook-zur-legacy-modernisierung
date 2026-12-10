<?php declare(strict_types=1);

namespace spriebsch\filmArchive\AnticorruptionLayer;

use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use spriebsch\filmArchive\Legacy\LegacyApi;
use spriebsch\filmArchive\NewSystem\ArchiveError;
use spriebsch\filmArchive\NewSystem\ArchiveException;
use spriebsch\filmArchive\NewSystem\FilmCopy;
use spriebsch\filmArchive\NewSystem\FilmFormat;
use spriebsch\filmArchive\NewSystem\LoanPeriod;
use spriebsch\filmArchive\NewSystem\OverdueLoan;
use UnexpectedValueException;

/** @phpstan-import-type CopyRow from LegacyApi */
#[CoversClass(LegacyArchiveAdapter::class)]
#[UsesClass(ArchiveException::class)]
#[UsesClass(FilmCopy::class)]
#[UsesClass(LoanPeriod::class)]
#[UsesClass(OverdueLoan::class)]
final class LegacyArchiveAdapterTest extends TestCase
{
    /**
     * @param array{string, int, int, int} $expectedRequest
     * @param array{int, int} $legacyReply
     */
    #[DataProvider('reservations')]
    public function testItTranslatesReservations(
        string $inventoryNumber,
        LoanPeriod $period,
        DateTimeImmutable $asOf,
        array $expectedRequest,
        array $legacyReply,
        int $expectedNumber,
    ): void {
        $legacy = $this->createMock(LegacyApi::class);
        $legacy->expects($this->once())->method('ins')->with($expectedRequest)->willReturn($legacyReply);

        $adapter = new LegacyArchiveAdapter($legacy);

        $this->assertSame($expectedNumber, $adapter->reserve($inventoryNumber, $period, $asOf));
    }

    /**
     * @return array<string, array{
     *     string, LoanPeriod, DateTimeImmutable, array{string, int, int, int}, array{int, int}, int
     * }>
     */
    public static function reservations(): array
    {
        return [
            'one calendar day on leap day in the caller’s timezone' => [
                'F-017',
                new LoanPeriod(new DateTimeImmutable('2028-02-29 01:00+14:00'), new DateTimeImmutable('2028-02-29')),
                new DateTimeImmutable('2028-02-28 23:00-10:00'),
                ['F-017', 20280229, 20280229, 20280228],
                [0, 42],
                42,
            ],
            'several calendar days crossing a year boundary' => [
                'A-001',
                new LoanPeriod(new DateTimeImmutable('2026-12-30'), new DateTimeImmutable('2027-01-03')),
                new DateTimeImmutable('2026-12-29'),
                ['A-001', 20261230, 20270103, 20261229],
                [0, 1],
                1,
            ],
        ];
    }

    /** @param array{int, int} $legacyReply */
    #[DataProvider('rejectedReservations')]
    public function testItTranslatesReservationRejections(array $legacyReply, ArchiveError $expectedReason): void
    {
        $legacy = $this->createMock(LegacyApi::class);
        $legacy->expects($this->once())->method('ins')->willReturn($legacyReply);
        $adapter = new LegacyArchiveAdapter($legacy);
        $day = new DateTimeImmutable('2026-05-06');

        try {
            $adapter->reserve('F-017', new LoanPeriod($day, $day), $day);
            $this->fail('Expected a reservation rejection.');
        } catch (ArchiveException $exception) {
            $this->assertSame($expectedReason, $exception->reason);
        }
    }

    /** @return array<string, array{array{int, int}, ArchiveError}> */
    public static function rejectedReservations(): array
    {
        return [
            'inventory number does not exist' => [[-1, 0], ArchiveError::UnknownFilmCopy],
            'copy already occupied' => [[-2, 0], ArchiveError::FilmCopyUnavailable],
        ];
    }

    /** @param array{int, int} $legacyReply */
    #[DataProvider('invalidReservationReplies')]
    public function testItRejectsInvalidReservationReplies(array $legacyReply, string $expectedMessage): void
    {
        $legacy = $this->createMock(LegacyApi::class);
        $legacy->expects($this->once())->method('ins')->willReturn($legacyReply);
        $adapter = new LegacyArchiveAdapter($legacy);
        $day = new DateTimeImmutable('2026-05-06');

        $this->expectExceptionObject(new UnexpectedValueException($expectedMessage));

        $adapter->reserve('F-017', new LoanPeriod($day, $day), $day);
    }

    /** @return array<string, array{array{int, int}, string}> */
    public static function invalidReservationReplies(): array
    {
        return [
            'success without a booking number' => [[0, 0], 'Missing legacy booking number.'],
            'undocumented status code' => [[-8, 0], 'Unknown legacy reservation status: -8.'],
        ];
    }

    public function testItSendsTheLoanNumberAndLocalCalendarDateForAReturn(): void
    {
        $legacy = $this->createMock(LegacyApi::class);
        $legacy->expects($this->once())->method('ret')->with(41, 20260506)->willReturn(0);

        (new LegacyArchiveAdapter($legacy))->recordReturn(41, new DateTimeImmutable('2026-05-06 01:00+14:00'));
    }

    #[DataProvider('rejectedReturns')]
    public function testItTranslatesReturnRejections(int $legacyStatus, ArchiveError $expectedReason): void
    {
        $legacy = $this->createMock(LegacyApi::class);
        $legacy->expects($this->once())->method('ret')->with(41, 20260506)->willReturn($legacyStatus);

        try {
            (new LegacyArchiveAdapter($legacy))->recordReturn(41, new DateTimeImmutable('2026-05-06'));
            $this->fail('Expected a return rejection.');
        } catch (ArchiveException $exception) {
            $this->assertSame($expectedReason, $exception->reason);
        }
    }

    /** @return array<string, array{int, ArchiveError}> */
    public static function rejectedReturns(): array
    {
        return [
            'loan does not exist' => [-1, ArchiveError::UnknownLoan],
            'copy is still reserved' => [-2, ArchiveError::LoanNotIssued],
            'copy has already come back' => [-3, ArchiveError::AlreadyReturned],
            'return is dated before the loan started' => [-4, ArchiveError::ReturnBeforeIssue],
        ];
    }

    public function testItRejectsAnUndocumentedReturnStatus(): void
    {
        $legacy = $this->createMock(LegacyApi::class);
        $legacy->expects($this->once())->method('ret')->willReturn(-8);

        $this->expectExceptionObject(new UnexpectedValueException('Unknown legacy return status: -8.'));

        (new LegacyArchiveAdapter($legacy))->recordReturn(41, new DateTimeImmutable('2026-05-06'));
    }

    /**
     * @param list<CopyRow> $legacyRows
     * @param list<FilmCopy> $expectedCopies
     */
    #[DataProvider('availabilityReplies')]
    public function testItTranslatesAvailableCopies(array $legacyRows, array $expectedCopies): void
    {
        $legacy = $this->createMock(LegacyApi::class);
        $legacy->expects($this->once())->method('free')->with([20260508, 20260509, 20260506])->willReturn($legacyRows);
        $period = new LoanPeriod(new DateTimeImmutable('2026-05-08'), new DateTimeImmutable('2026-05-09'));

        $copies = (new LegacyArchiveAdapter($legacy))->availableCopies($period, new DateTimeImmutable('2026-05-06'));

        $this->assertEquals($expectedCopies, $copies);
    }

    /** @return array<string, array{list<CopyRow>, list<FilmCopy>}> */
    public static function availabilityReplies(): array
    {
        return [
            'no copies available' => [[], []],
            'one 16 mm copy preserves its inventory number' => [
                [['nr' => 'F-017', 'txt' => 'The River at Dawn', 'f' => 1]],
                [new FilmCopy('F-017', 'The River at Dawn', FilmFormat::SixteenMillimetre)],
            ],
            'several copies with different formats preserve their order' => [
                [
                    ['nr' => 'F-023', 'txt' => 'Night Train North', 'f' => 3],
                    ['nr' => 'F-017', 'txt' => 'The River at Dawn', 'f' => 1],
                ],
                [
                    new FilmCopy('F-023', 'Night Train North', FilmFormat::ThirtyFiveMillimetre),
                    new FilmCopy('F-017', 'The River at Dawn', FilmFormat::SixteenMillimetre),
                ],
            ],
        ];
    }

    public function testItRejectsAnUndocumentedFilmFormat(): void
    {
        $legacy = $this->createMock(LegacyApi::class);
        $legacy->expects($this->once())->method('free')->willReturn([['nr' => 'F-017', 'txt' => 'The River at Dawn', 'f' => 7]]);
        $day = new DateTimeImmutable('2026-05-06');

        $this->expectExceptionObject(new UnexpectedValueException('Unknown legacy film format: 7.'));

        (new LegacyArchiveAdapter($legacy))->availableCopies(new LoanPeriod($day, $day), $day);
    }

    /**
     * @param list<array{int, CopyRow, int}> $legacyRows
     * @param list<OverdueLoan> $expectedLoans
     */
    #[DataProvider('overdueReplies')]
    public function testItTranslatesOverdueLoans(
        DateTimeImmutable $asOf,
        int $expectedRequest,
        array $legacyRows,
        array $expectedLoans,
    ): void {
        $legacy = $this->createMock(LegacyApi::class);
        $legacy->expects($this->once())->method('late')->with($expectedRequest)->willReturn($legacyRows);

        $loans = (new LegacyArchiveAdapter($legacy))->overdueLoans($asOf);

        $this->assertEquals($expectedLoans, $loans);
    }

    /** @return array<string, array{DateTimeImmutable, int, list<array{int, CopyRow, int}>, list<OverdueLoan>}> */
    public static function overdueReplies(): array
    {
        return [
            'no overdue loans' => [new DateTimeImmutable('2026-05-06'), 20260506, [], []],
            'first overdue day after a daylight-saving change' => [
                new DateTimeImmutable('2026-03-30 00:30 Europe/Berlin'),
                20260330,
                [[41, ['nr' => 'F-023', 'txt' => 'Night Train North', 'f' => 3], 20260329]],
                [new OverdueLoan(
                    41,
                    new FilmCopy('F-023', 'Night Train North', FilmFormat::ThirtyFiveMillimetre),
                    new DateTimeImmutable('2026-03-29 UTC'),
                    1,
                )],
            ],
            'several loans overdue across month and leap-day boundaries' => [
                new DateTimeImmutable('2028-03-02'),
                20280302,
                [
                    [41, ['nr' => 'F-023', 'txt' => 'Night Train North', 'f' => 3], 20280229],
                    [42, ['nr' => 'F-017', 'txt' => 'The River at Dawn', 'f' => 1], 20280131],
                ],
                [
                    new OverdueLoan(
                        41,
                        new FilmCopy('F-023', 'Night Train North', FilmFormat::ThirtyFiveMillimetre),
                        new DateTimeImmutable('2028-02-29 UTC'),
                        2,
                    ),
                    new OverdueLoan(
                        42,
                        new FilmCopy('F-017', 'The River at Dawn', FilmFormat::SixteenMillimetre),
                        new DateTimeImmutable('2028-01-31 UTC'),
                        31,
                    ),
                ],
            ],
        ];
    }

    #[DataProvider('invalidOverdueDates')]
    public function testItRejectsInvalidDueDates(int $legacyDueCode, string $expectedMessage): void
    {
        $legacy = $this->createMock(LegacyApi::class);
        $legacy->expects($this->once())->method('late')->willReturn([
            [41, ['nr' => 'F-023', 'txt' => 'Night Train North', 'f' => 3], $legacyDueCode],
        ]);

        $this->expectExceptionObject(new UnexpectedValueException($expectedMessage));

        (new LegacyArchiveAdapter($legacy))->overdueLoans(new DateTimeImmutable('2026-05-06'));
    }

    /** @return array<string, array{int, string}> */
    public static function invalidOverdueDates(): array
    {
        return [
            'zero sentinel is invalid for a due date' => [0, 'Invalid legacy date: 0.'],
            'calendar rollover is rejected' => [20260229, 'Invalid legacy date: 20260229.'],
            'more than eight digits cannot be parsed' => [100000000, 'Invalid legacy date: 100000000.'],
            'due on the snapshot date' => [20260506, 'Legacy loan 41 is not overdue.'],
            'due after the snapshot date' => [20260507, 'Legacy loan 41 is not overdue.'],
        ];
    }

    #[DataProvider('unsupportedDates')]
    public function testItRejectsUnrepresentableDatesBeforeCallingLegacy(string $date): void
    {
        $legacy = $this->createMock(LegacyApi::class);
        $legacy->expects($this->never())->method('ret');

        $this->expectException(InvalidArgumentException::class);

        (new LegacyArchiveAdapter($legacy))->recordReturn(41, new DateTimeImmutable($date));
    }

    /** @return array<string, array{string}> */
    public static function unsupportedDates(): array
    {
        return [
            'year zero' => ['0000-01-01'],
            'year with more than four digits' => ['+10000-01-01'],
        ];
    }
}
