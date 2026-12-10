<?php declare(strict_types=1);

namespace spriebsch\filmArchive\Legacy;

/**
 * @phpstan-import-type CopyRow from LegacyApi
 * @phpstan-import-type BookingRow from LegacyApi
 */
final class LegacyArchive implements LegacyApi
{
    private const HELD = 4;
    private const OUT = 9;

    private int $nextNr;

    /**
     * @param array<string, CopyRow> $inventory
     * @param array<int, BookingRow> $log
     */
    public function __construct(private array $inventory, private array $log)
    {
        $this->nextNr = $log === [] ? 1 : max(array_keys($log)) + 1;
    }

    public static function sample(): self
    {
        return new self(
            [
                'F-017' => ['nr' => 'F-017', 'txt' => 'The River at Dawn', 'f' => 1],
                'F-023' => ['nr' => 'F-023', 'txt' => 'Night Train North', 'f' => 3],
            ],
            [41 => ['F-023', 20260501, 20260504, self::OUT, 0]],
        );
    }

    public function free(array $q): array
    {
        [$from, $to, $today] = $q;
        $rows = [];

        foreach ($this->inventory as $key => $row) {
            if (!$this->occupied($key, $from, $to, $today)) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    public function ins(array $data): array
    {
        [$key, $from, $to, $today] = $data;

        if (!isset($this->inventory[$key])) {
            return [-1, 0];
        }

        if ($this->occupied($key, $from, $to, $today)) {
            return [-2, 0];
        }

        $nr = $this->nextNr++;
        $this->log[$nr] = [$key, $from, $to, self::HELD, 0];

        return [0, $nr];
    }

    public function ret(int $nr, int $dt): int
    {
        $row = $this->log[$nr] ?? null;

        if ($row === null) {
            return -1;
        }

        if ($row[3] !== self::OUT) {
            return -2;
        }

        if ($row[4] !== 0) {
            return -3;
        }

        if ($dt < $row[1]) {
            return -4;
        }

        $this->log[$nr][4] = $dt;

        return 0;
    }

    public function late(int $dt): array
    {
        $rows = [];

        foreach ($this->log as $nr => [$key, , $due, $state, $back]) {
            if ($state === self::OUT && $back === 0 && $due < $dt) {
                $rows[] = [$nr, $this->inventory[$key], $due];
            }
        }

        return $rows;
    }

    /** @return BookingRow|false */
    public function read(int $nr): array|false
    {
        return $this->log[$nr] ?? false;
    }

    private function occupied(string $key, int $from, int $to, int $today): bool
    {
        foreach ($this->log as [$copy, $start, $due, $state, $back]) {
            if ($copy !== $key || $start > $to) {
                continue;
            }

            if ($state === self::OUT && $back === 0 && $due < $today) {
                return true;
            }

            $last = $back === 0 ? $due : $back;

            if ($last >= $from) {
                return true;
            }
        }

        return false;
    }
}
