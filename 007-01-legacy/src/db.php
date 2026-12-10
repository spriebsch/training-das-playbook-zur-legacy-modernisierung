<?php

function theaterFile(): string
{
    $file = getenv('THEATER_DB');
    return $file === false || $file === '' ? __DIR__ . '/var/theater.sqlite' : $file;
}

function theaterDb(): PDO
{
    $d = new PDO('sqlite:' . theaterFile());
    $d->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $d->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $d->exec('PRAGMA foreign_keys=ON');
    $d->exec('PRAGMA busy_timeout=5000');
    return $d;
}

/** @param array<int|string, scalar|null> $a */
function q(PDO $d, string $s, array $a = []): PDOStatement
{
    $o = $d->prepare($s);
    if ($o === false) {
        throw new RuntimeException('SQL-Anweisung konnte nicht vorbereitet werden.');
    }
    $o->execute($a);
    return $o;
}

/** @return array<string, int|string|null>|null */
function zeile(PDOStatement $anweisung): ?array
{
    /** @var array<string, int|string|null>|false $row */
    $row = $anweisung->fetch(PDO::FETCH_ASSOC);
    return $row === false ? null : $row;
}

/** @return list<array<string, int|string|null>> */
function zeilen(PDOStatement $anweisung): array
{
    /** @var list<array<string, int|string|null>> $zeilen */
    $zeilen = $anweisung->fetchAll(PDO::FETCH_ASSOC);
    return $zeilen;
}

/**
 * @param array<int|string, scalar|null> $a
 * @return array<string, int|string|null>|null
 */
function one(PDO $d, string $s, array $a = []): ?array
{
    return zeile(q($d, $s, $a));
}

/** @param int|string $wert */
function brettAbfrage(SQLite3 $db, string $sql, string $parameter, $wert): SQLite3Result
{
    $anweisung = $db->prepare($sql);
    if ($anweisung === false || !$anweisung->bindValue($parameter, $wert, is_int($wert) ? SQLITE3_INTEGER : SQLITE3_TEXT)) {
        throw new RuntimeException('Abfrage für das Schwarze Brett konnte nicht vorbereitet werden.');
    }

    $ergebnis = $anweisung->execute();
    if ($ergebnis === false) {
        throw new RuntimeException('Abfrage für das Schwarze Brett konnte nicht ausgeführt werden.');
    }
    return $ergebnis;
}

class DispoFehler extends RuntimeException
{
}

/**
 * @template T
 * @param callable(): T $f
 * @return T
 */
function schreibe(PDO $d, callable $f)
{
    $d->exec('BEGIN IMMEDIATE');
    try {
        $r = $f();
        $d->exec('COMMIT');
        return $r;
    } catch (Throwable $e) {
        $d->exec('ROLLBACK');
        throw $e;
    }
}
