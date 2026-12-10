<?php

function theaterFile()
{
    $file = getenv('THEATER_DB');
    return $file === false || $file === '' ? __DIR__ . '/var/theater.sqlite' : $file;
}

function theaterDb()
{
    $d = new PDO('sqlite:' . theaterFile());
    $d->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $d->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $d->exec('PRAGMA foreign_keys=ON');
    $d->exec('PRAGMA busy_timeout=5000');
    return $d;
}

function q($d, $s, $a = array())
{
    $o = $d->prepare($s);
    $o->execute($a);
    return $o;
}

function one($d, $s, $a = array())
{
    $row = q($d, $s, $a)->fetch();
    return $row === false ? null : $row;
}

class DispoFehler extends RuntimeException
{
}

function schreibe($d, $f)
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
