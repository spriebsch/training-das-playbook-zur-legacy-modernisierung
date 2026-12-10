<?php declare(strict_types=1);

namespace spriebsch\filmArchive\Legacy;

/**
 * @phpstan-type CopyRow array{nr: string, txt: string, f: int}
 * @phpstan-type BookingRow array{0: string, 1: int, 2: int, 3: int, 4: int}
 */
interface LegacyApi
{
    /**
     * @param array{0: int, 1: int, 2: int} $q
     * @return list<CopyRow>
     */
    public function free(array $q): array;

    /**
     * @param array{0: string, 1: int, 2: int, 3: int} $data
     * @return array{0: int, 1: int}
     */
    public function ins(array $data): array;

    public function ret(int $nr, int $dt): int;

    /** @return list<array{0: int, 1: CopyRow, 2: int}> */
    public function late(int $dt): array;
}
