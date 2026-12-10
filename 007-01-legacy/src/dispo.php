<?php

function z(string $t, string $u = '00:00'): int
{
    return (int) (strtotime($t . ' ' . $u . ' UTC') / 60);
}

/** @param mixed $t */
function datum($t): bool
{
    return is_string($t) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $t)
        && gmdate('Y-m-d', z($t) * 60) === $t;
}

function kalender(string $t): string
{
    return datum($t) ? $t : '2026-11-16';
}

/**
 * @param Zeitfenster $x
 * @return array{int, int}
 */
function band(array $x): array
{
    return array(z($x['day'], $x['start']), z($x['day'], $x['end']) + ($x['end'] < $x['start'] ? 1440 : 0));
}

function schnitt(int $a, int $b, int $c, int $d): bool
{
    return $a < $d && $c < $b;
}

function zeitraum(string $t, string $s, string $e): void
{
    if (!datum($t) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $s)
        || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $e) || $s == $e) {
        throw new DispoFehler('Datum und Uhrzeiten prüfen. Beginn und Ende müssen verschieden sein.');
    }
}

/** @return Raum|null */
function raum(PDO $d, int $i): ?array
{
    /** @var Raum|null $raum */
    $raum = one($d, 'SELECT * FROM room WHERE id=?', array($i));
    return $raum;
}

/** @return Termin */
function termin(PDO $d, int $i): array
{
    /** @var Termin|null $x */
    $x = one($d, 'SELECT * FROM rehearsal WHERE id=?', array($i));
    if (!$x) throw new DispoFehler('Probe nicht gefunden.');
    return $x;
}

/** @param array{language: string, production: int} $x */
function sprache(PDO $d, array $x): string
{
    if ($x['language'] != '') return $x['language'];
    $produktion = one($d, 'SELECT language FROM production WHERE id=?', array($x['production']));
    return (string) ($produktion['language'] ?? '');
}

/**
 * @param Bestellung $s
 * @return list<int>
 */
function aufruf(PDO $d, array $s): array
{
    if (one($d, 'SELECT 1 FROM frozen WHERE rehearsal=?', array($s['rehearsal']))) {
        /** @var list<int> $personen */
        $personen = q($d, 'SELECT person FROM called WHERE slot=?', array($s['id']))->fetchAll(PDO::FETCH_COLUMN);
        return $personen;
    }
    /** @var list<int> $personen */
    $personen = q($d, 'SELECT person FROM member WHERE troupe=? AND person NOT IN (SELECT person FROM exclusion WHERE slot=?)',
        array($s['troupe'], $s['id']))->fetchAll(PDO::FETCH_COLUMN);
    return $personen;
}

/**
 * @param Termin $r
 * @return list<Einsatz>
 */
function nummern(PDO $d, array $r): array
{
    $p = band($r);
    $l = array();
    $m = array();
    $sx = q($d, 'SELECT s.*, coalesce(c.person, CASE WHEN NOT EXISTS (
            SELECT 1 FROM frozen_role f WHERE f.rehearsal=s.rehearsal AND f.role=s.role) THEN rr.active END) AS cast FROM slot s LEFT JOIN role rr ON rr.id=s.role
        LEFT JOIN cover c ON c.role=s.role AND c.rehearsal=s.rehearsal WHERE s.rehearsal=? ORDER BY s.id',
        array($r['id']));
    $lng = sprache($d, $r);
    /** @var list<Bestellung&array{cast: int|null, ...}> $bestellungen */
    $bestellungen = zeilen($sx);
    foreach ($bestellungen as $s) {
        if ($s['recorded']) continue;
        $ar = $s['troupe'] ? aufruf($d, $s) : array($s['role'] ? $s['cast'] : $s['person']);
        $a = $p[0];
        $b = $p[1];
        if ($r['order_fixed'] && $s['a'] !== null && $s['b'] !== null) {
            $a += $s['a'];
            $b = $p[0] + $s['b'];
            if ($a < $p[0] || $a >= $b || $b > $p[1]) {
                throw new DispoFehler('Ein Bestellfenster liegt außerhalb der Probe.');
            }
        }
        foreach ($ar as $n) {
            if (!$n) continue;
            $l[] = array($n, $a, $b, $s['costume'], $s['role'], $s['scene'], 'R');
            if ($s['role']) {
                $k = $n . '/' . $s['role'];
                if (!isset($m[$k]) || $a < $m[$k][1]) {
                    $v = one($d, 'SELECT mask FROM qual WHERE role=? AND person=? AND lang=?',
                        array($s['role'],$n,$lng));
                    $m[$k] = array($n, $a, (int) ($v['mask'] ?? 0));
                }
            }
        }
    }

    foreach ($m as $y) {
        if ($y[2]) $l[] = array($y[0], $y[1] - $y[2], $y[1], 0, null, '', 'M');
    }
    $tech = array($r['cues'] ? $r['insp'] : null, ($r['stunt'] && $r['full_run']) ? $r['stunt_coord'] : null);
    foreach (array_unique(array_filter($tech)) as $v) $l[] = array($v, $p[0], $p[1], 0, null, '', 'R');
    return $l;
}

/** @param array{id: int} $r */
function freigabe(PDO $d, array $r, string $note): void
{
    q($d, 'INSERT INTO journal(rehearsal,note) VALUES (?,?)', array($r['id'], $note));
}

function personName(PDO $d, int $i): string
{
    $person = one($d, 'SELECT name FROM person WHERE id=?', array($i));
    return (string) ($person['name'] ?? '');
}

/** @param Termin $r */
function raus(PDO $d, array $r, string $grund): void
{
    q($d, "UPDATE rehearsal SET previous_status=status,status='X' WHERE id=?", array($r['id']));
    if ($r['status'] == 'B') {
        foreach (nummern($d, $r) as $o) {
            if (one($d, 'SELECT guest FROM person WHERE id=? AND guest=1', array($o[0]))) {
                q($d, 'INSERT INTO guest_hold(rehearsal,person,a,b) VALUES (?,?,?,?)
                    ON CONFLICT(rehearsal,person,a,b) DO UPDATE SET release=NULL',
                    array($r['id'],$o[0],$o[1],$o[2]));
            }
        }
    }
    q($d, 'INSERT OR IGNORE INTO cover SELECT DISTINCT s.rehearsal,s.role,rr.active FROM slot s
        JOIN role rr ON rr.id=s.role WHERE s.rehearsal=? AND rr.active IS NOT NULL AND NOT EXISTS
        (SELECT 1 FROM frozen_role f WHERE f.rehearsal=s.rehearsal AND f.role=s.role)', array($r['id']));
    q($d, 'INSERT OR IGNORE INTO frozen_role SELECT DISTINCT rehearsal,role FROM slot WHERE rehearsal=? AND role IS NOT NULL',
        array($r['id']));
    freigabe($d, $r, $grund);
}

/**
 * @param Termin $r
 * @param array{studio: int} $s
 */
function np(array $r, array $s): int
{
    return $r['kind'] == 'T' ? (($r['fog'] && $s['studio']) ? 30 : 15) : 0;
}

/**
 * @param Termin $r
 * @return list<TerminMitRaum>
 */
function pruef(PDO $d, array $r, bool $ok = false): array
{
    $z = band($r);
    $r0 = raum($d, $r['room']);
    if ($r0 === null) {
        throw new LogicException('Der Raum der Probe fehlt.');
    }
    $xx = nummern($d, $r);
    $w = array();
    $fix = $r['status'] == 'B';
    if ($fix) {
        if ($r['barefoot'] && $r['kind'] != 'L' && !$r0['floor_ok'])
            throw new DispoFehler('Die Bodenfreigabe für diese Probe fehlt.');
        if ($r['cues'] && !$r['insp']) throw new DispoFehler('Für die technischen Zeichen fehlt die Inspizienz.');
        if ($r['stunt'] && $r['full_run'] && !$r['stunt_coord'])
            throw new DispoFehler('Für den vollständigen Durchlauf fehlt die Stuntkoordination.');
    }
    foreach ($xx as $i => $aa) {
        if ($fix && $aa[0] == 1 && !$r['approved'] && gmdate('N', $aa[1] * 60) == 1
            && $aa[1] % 1440 < 660) {
            throw new DispoFehler('Für Klaus Kinski fehlt die Dispositionsfreigabe.');
        }
        if ($fix && $aa[4] && !one($d, 'SELECT 1 FROM qual WHERE person=? AND role=? AND lang=?',
            array($aa[0],$aa[4],sprache($d, $r)))) {
            throw new DispoFehler('Für diese Rolle fehlt die Sprachfreigabe.');
        }
        for ($j = 0; $j < $i; $j++) {
            $bb = $xx[$j];
            if ($aa[0] == $bb[0] && schnitt($aa[1],$aa[2],$bb[1],$bb[2])
                && (($aa[4] && $bb[4] && $aa[4] != $bb[4]) || $aa[6] != $bb[6])) {
                throw new DispoFehler(personName($d, $aa[0]) . ' hat zwei gleichzeitige Einsätze in dieser Probe.');
            }
        }
        /** @var list<Zeitfenster&array{kind: string, ...}> $zusatzbestellungen */
        $zusatzbestellungen = zeilen(q($d, 'SELECT * FROM auxiliary WHERE person=? AND day BETWEEN date(?,\'-1 day\') AND date(?,\'+1 day\')',
            array($aa[0],$r['day'],$r['day'])));
        foreach ($zusatzbestellungen as $aw) {
            $b = band($aw);
            if (schnitt($aa[1],$aa[2],$b[0],$b[1])) throw new DispoFehler(personName($d, $aa[0]) . ' ist in ' . $aw['kind'] . ' bestellt.');
        }
        if (one($d, 'SELECT 1 FROM guest_hold WHERE rehearsal<>? AND person=? AND release IS NULL AND a<? AND b>?',
            array($r['id'],$aa[0],$aa[2],$aa[1]))) {
            throw new DispoFehler('Beim Gast ' . personName($d, $aa[0]) . ' ist eine Absage noch offen.');
        }
    }

    $rs = q($d, "SELECT t.*, x.building, x.public_passage, x.studio FROM rehearsal t JOIN room x ON x.id=t.room
        WHERE t.id<>? AND t.status<>'X' AND t.day BETWEEN date(?,'-2 day') AND date(?,'+2 day')",
        array($r['id'],$r['day'],$r['day']));
    /** @var list<TerminMitRaum> $andereProben */
    $andereProben = zeilen($rs);
    foreach ($andereProben as $s) {
        $p = band($s);
        if ($r['room'] == $s['room']) {
            $h = $r['kind'] == 'T' ? 20 : 0;
            $k = $s['kind'] == 'T' ? 20 : 0;
            $x = np($r, $r0);
            $y = np($s, $s);
            if ($r['kind'] == 'T' && $s['kind'] == 'T' && $r['production'] == $s['production']
                && $r['setup'] != '' && $r['setup'] == $s['setup']) {
                if ($p[0] >= $z[1]) {
                    $k = 0;
                    if ($x != 30) $x = 0;
                } elseif ($z[0] >= $p[1]) {
                    $h = 0;
                    if ($y != 30) $y = 0;
                }
            }
            if (schnitt($z[0]-$h, $z[1]+$x, $p[0]-$k, $p[1]+$y)) {
                if ($fix && $s['status'] == 'V' && $ok) {
                    $w[] = $s;
                    continue;
                }
                throw new DispoFehler('Raumbelegung kollidiert mit „' . $s['title'] . '“.');
            }
        }
        if ($r['kind'] == 'F' && $r['photo_original'] && $s['kind'] == 'F' && $s['photo_original'] == $r['photo_original']
            && schnitt($z[0],$z[1],$p[0],$p[1])) {
            throw new DispoFehler('Die Originalrequisite ist für „' . $s['title'] . '“ reserviert.');
        }

        foreach (nummern($d, $s) as $bb) {
            foreach ($xx as $aa) {
                if ($aa[0] != $bb[0]) continue;
                if ($aa[1] <= $bb[1]) {
                    $a = $aa; $b = $bb; $t = $r;
                } else {
                    $a = $bb; $b = $aa; $t = $s;
                }
                $n = 0;
                if ($r0['building'] != $s['building']) {
                    $n = $a[3] || $b[3] ? 25 : 12;
                } elseif ($r['room'] != $s['room'] && $r0['public_passage'] && $s['public_passage']) {
                    $n = 5;
                    $dt = gmdate('Y-m-d', $a[2] * 60);
                    /** @var list<Zeitfenster> $einlasszeiten */
                    $einlasszeiten = zeilen(q($d, "SELECT * FROM admission WHERE day BETWEEN date(?,'-1 day') AND date(?,'+1 day')",
                        array($dt, $dt)));
                    foreach ($einlasszeiten as $fenster) {
                        $f = band($fenster);
                        if (schnitt($a[2],$a[2]+5,$f[0],$f[1])) $n = 12;
                    }
                }
                if ($a[0] == 1 && $a[6] == 'R' && $t['kind'] == 'R') $n = max($n, 30);
                if ($a[2] + $n > $b[1]) {
                    throw new DispoFehler(personName($d, $aa[0]) . ' kollidiert mit „' . $s['title'] . '“.');
                }
            }
        }
    }
    return $w;
}

/** @return list<string> */
function pausen(PDO $d, string $day): array
{
    $k = array();
    /** @var list<Termin> $proben */
    $proben = zeilen(q($d, "SELECT * FROM rehearsal WHERE status='B' AND day BETWEEN date(?,'-1 day') AND date(?,'+1 day')", array($day,$day)));
    foreach ($proben as $r) {
        foreach (nummern($d, $r) as $o) {
            if ($o[2] <= z($day) || $o[1] >= z($day) + 1440) continue;
            if ($o[6] == 'R') $k[$o[0]]['r'][$r['id']][] = array($o[1],$o[2]);
            else $k[$o[0]]['m'][] = array($o[1],$o[2]);
        }
    }
    $rtn = array();
    foreach ($k as $i => $ds) {
        $m = $ds['m'] ?? array();
        /** @var list<Zeitfenster> $zusatzbestellungen */
        $zusatzbestellungen = zeilen(q($d, "SELECT * FROM auxiliary WHERE person=? AND day BETWEEN date(?,'-1 day') AND ?",
            array($i,$day,$day)));
        foreach ($zusatzbestellungen as $row) $m[] = band($row);
        sort($m);
        $p = array();
        foreach ($ds['r'] ?? array() as $bs) {
            $p[] = array(min(array_column($bs,0)),max(array_column($bs,1)));
        }
        sort($p);
        for ($u = 1; $u < count($p); $u++) {
            $a = $p[$u-1][1];
            $b = $p[$u][0];
            $size = 0;
            foreach ($m as $t) {
                if ($t[0] < $b && $t[1] > $a) {
                    $size = max($size, $t[0] - $a);
                    $a = max($a,$t[1]);
                }
            }
            if (max($size,$b-$a) < 30) {
                $rtn[] = personName($d, $i) . ' hat vor ' . gmdate('H:i', $b * 60) . ' keine durchgehende Pause von 30 Minuten.';
            }
        }
    }
    return $rtn;
}
