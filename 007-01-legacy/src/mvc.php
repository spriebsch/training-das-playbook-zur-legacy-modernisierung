<?php

class DispositionController
{
    private PDO $d;

    function __construct(PDO $d)
    {
        $this->d = $d;
    }

    function listeAction(string $day, int $id, string $meldung = ''): string
    {
        $d = $this->d;
        $rows = zeilen(q($d, 'SELECT r.*,x.name AS room_name FROM rehearsal r JOIN room x ON x.id=r.room WHERE r.day=? ORDER BY r.start,r.id', array($day)));
        $row = $id ? one($d, 'SELECT * FROM rehearsal WHERE id=?', array($id)) : null;
        $people = zeilen(q($d, 'SELECT id,name FROM person ORDER BY name'));
        $rooms = zeilen(q($d, 'SELECT id,name FROM room ORDER BY id'));
        $prod = zeilen(q($d, 'SELECT id,name FROM production ORDER BY id'));
        $props = zeilen(q($d, 'SELECT id,name FROM prop ORDER BY id'));
        $slots = $row ? zeilen(q($d, "SELECT s.*, coalesce(r.name,p.name,'Ensemble ' || s.troupe) AS label FROM slot s
            LEFT JOIN role r ON r.id=s.role LEFT JOIN person p ON p.id=s.person WHERE s.rehearsal=? ORDER BY s.id",
            array($row['id']))) : array();
        $roles = $row ? zeilen(q($d, 'SELECT id,name FROM role WHERE production=?', array($row['production']))) : array();
        $holds = zeilen(q($d, 'SELECT DISTINCT g.rehearsal,g.person,p.name,r.title FROM guest_hold g JOIN person p ON p.id=g.person
            JOIN rehearsal r ON r.id=g.rehearsal WHERE r.day=? AND release IS NULL', array($day)));
        $warn = pausen($d, $day);
        ob_start();
        require __DIR__ . '/dispo-view.php';
        return seite('Disposition', ob_get_clean(), $day);
    }

    /** @param array<array-key, mixed> $a */
    function terminAction(array $a): int
    {
        $d = $this->d;
        $id = (int) val($a, 'id');
        $op = val($a, 'op');
        if ($op == 'absagen') {
            $r = termin($d, $id);
            if ($r['status'] != 'X') raus($d, $r, 'Probe abgesagt');
            return $id;
        }
        $old = $id ? termin($d, $id) : null;
        if ($old && ($old['status'] == 'X') != ($op == 'wieder')) {
            throw new DispoFehler('Diesen Vorgang zuerst in der Terminliste neu öffnen.');
        }
        $day = val($a, 'day');
        $start = val($a, 'start');
        $end = val($a, 'end');
        zeitraum($day, $start, $end);
        $room = (int) val($a, 'room');
        $prod = $old ? $old['production'] : (int) val($a, 'production');
        $title = trim(val($a, 'title'));
        $kind = val($a, 'kind');
        $lang = val($a, 'language');
        if ($title == '' || strlen($title) > 160 || !in_array($kind,array('L','R','T','F'),true) ||
            !in_array($lang,array('','de','en'),true) || !raum($d,$room) ||
            !one($d,'SELECT 1 FROM production WHERE id=?',array($prod))) {
            throw new DispoFehler('Bitte Titel, Produktion, Raum und Probenart prüfen.');
        }

        $s = $op == 'buchen' ? 'B' : ($old && $old['status'] == 'B' ? 'B' : 'V');
        if ($op == 'wieder') $s = ($old['previous_status'] ?? null) ?: 'V';
        $r = array('title'=>$title, 'production'=>$prod,'day'=>$day,'start'=>$start,'end'=>$end,'room'=>$room,'status'=>$s,
            'kind'=>$kind,'setup'=>trim(val($a,'setup')), 'fog'=>(int) isset($a['fog']), 'language'=>$lang,
            'order_fixed'=>(int) isset($a['order_fixed']),'cues'=>(int) isset($a['cues']),
            'insp'=>$this->wahl('person',val($a,'insp')), 'barefoot'=>(int) isset($a['barefoot']),
            'stunt'=>(int) isset($a['stunt']), 'full_run'=>(int) ($kind != 'L' && isset($a['full_run'])),
            'stunt_coord'=>$this->wahl('person',val($a,'stunt_coord')),
            'photo_original'=>$this->wahl('prop',val($a,'photo_original')), 'approved'=>(int) isset($a['approved']));
        if ($old) {
            $set = array();
            foreach (array_keys($r) as $k) $set[] = $k . '=?';
            q($d, 'UPDATE rehearsal SET ' . implode(',', $set) . ' WHERE id=?', array_merge(array_values($r),array($id)));
        } else {
            q($d, 'INSERT INTO rehearsal (' . implode(',',array_keys($r)) . ') VALUES (' .
                implode(',',array_fill(0,count($r),'?')) . ')', array_values($r));
            $id = (int) $d->lastInsertId();
        }

        $r = termin($d, $id);
        foreach (pruef($d, $r, isset($a['override'])) as $x) {
            raus($d, $x, 'Vormerkung wegen „' . $title . '“ freigegeben');
            freigabe($d, $r, 'Vorrang vor „' . $x['title'] . '“ bestätigt');
        }
        if ($op == 'wieder') {
            q($d, 'UPDATE guest_hold SET release=? WHERE rehearsal=? AND release IS NULL', array('wieder angesetzt',$id));
            freigabe($d, $r, 'Probe wieder angesetzt');
        } elseif (!$old) {
            freigabe($d, $r, $s == 'B' ? 'Probe angesetzt und bestätigt' : 'Probe vorgemerkt');
        } else {
            $alt = $old['day'] . ' ' . $old['start'] . '–' . $old['end'];
            $neu = $day . ' ' . $start . '–' . $end;
            if ($alt != $neu || $old['room'] != $room) {
                freigabe($d,$r,'Termin geändert: ' . $alt . ' / ' . (raum($d,$old['room'])['name'] ?? '') .
                    ' → ' . $neu . ' / ' . (raum($d,$room)['name'] ?? ''));
            } else {
                freigabe($d,$r,$old['status'] != $s ? 'Probe bestätigt' : 'Dispositionsdaten geändert');
            }
        }
        if ($r['status'] == 'B' && one($d,'SELECT 1 FROM publication WHERE day=?',array($r['day']))) {
            $this->festschreiben($r['id']);
        }
        if ($r['approved'] && (!$old || !$old['approved'])) freigabe($d, $r, 'Dispositionsfreigabe erteilt');
        return $id;
    }

    function wahl(string $table, string $val): ?int
    {
        if ($val === '') return null;
        $i = (int) $val;
        if (!one($this->d, "SELECT 1 FROM $table WHERE id=?",array($i))) throw new DispoFehler('Auswahl nicht gefunden.');
        return $i;
    }

    /** @param array<array-key, mixed> $a */
    function aufrufAction(array $a): int
    {
        $d = $this->d;
        $r = termin($d,(int) val($a,'id'));
        if ($r['status'] == 'X') throw new DispoFehler('Die Probe ist abgesagt.');
        $op = val($a,'op');
        if ($op == 'einsatz') {
            $person = $this->wahl('person',val($a,'person'));
            $role = $this->wahl('role',val($a,'role'));
            $troupe = val($a,'troupe') == '1' ? 1 : null;
            $x = val($a,'a');
            $y = val($a,'b');
            if ((int) ($person !== null) + (int) ($role !== null) + (int) ($troupe !== null) != 1
                || ($role && !one($d,'SELECT 1 FROM role WHERE id=? AND production=?',array($role,$r['production'])))
                || (($x !== '' || $y !== '') && (!ctype_digit($x) || !ctype_digit($y) || (int) $x >= (int) $y || (int) $y > 1439))) {
                throw new DispoFehler('Eine Rolle, Person oder Ensemble wählen und das Zeitfenster prüfen.');
            }
            if ($troupe && one($d,'SELECT 1 FROM frozen WHERE rehearsal=?',array($r['id']))) {
                throw new DispoFehler('Für bereits veröffentlichte Proben einzelne Personen nachbestellen.');
            }
            q($d, 'INSERT INTO slot(rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (?,?,?,?,?,?,?,?,?)',
                array($r['id'],trim(val($a,'scene')),$role,$person,$troupe,$x === '' ? null : (int) $x,
                    $y === '' ? null :(int) $y,(int) isset($a['costume']),(int) isset($a['recorded'])));
        } else {
            /** @var Bestellung|null $s */
            $s = one($d,'SELECT * FROM slot WHERE id=? AND rehearsal=?',array((int) val($a,'slot'),$r['id']));
            if (!$s) throw new DispoFehler('Bestellung nicht gefunden.');
            if ($op == 'aufnahme') {
                q($d,'UPDATE slot SET recorded=? WHERE id=?',array(1 - $s['recorded'],$s['id']));
            } else {
                $person = $this->wahl('person',val($a,'person'));
                if (!$s['troupe'] || !$person) throw new DispoFehler('Ensemble und Person wählen.');
                if ($op == 'gruppen_ausnahme') {
                    q($d, 'INSERT OR IGNORE INTO exclusion VALUES (?,?)', array($s['id'],$person));
                    q($d, 'DELETE FROM called WHERE slot=? AND person=?', array($s['id'],$person));
                } elseif ($op == 'nachbestellen') {
                    if ($this->gefroren($r['id'])) {
                        q($d, 'INSERT OR IGNORE INTO called VALUES (?,?)', array($s['id'],$person));
                    } else {
                        q($d, 'DELETE FROM exclusion WHERE slot=? AND person=?', array($s['id'],$person));
                    }
                }
            }
        }
        pruef($d, $r);
        if ($r['status'] == 'B' && one($d,'SELECT 1 FROM publication WHERE day=?',array($r['day']))) {
            $this->festschreiben($r['id']);
        }
        freigabe($d,$r,'Bestellung geändert');
        return $r['id'];
    }

    function gefroren(int $id): bool
    {
        return one($this->d, 'SELECT 1 FROM frozen WHERE rehearsal=?', array($id)) !== null;
    }

    function festschreiben(int $id): void
    {
        $d = $this->d;
        if ($this->gefroren($id)) return;
        /** @var list<Bestellung> $slots */
        $slots = zeilen(q($d,'SELECT * FROM slot WHERE rehearsal=? AND troupe IS NOT NULL',array($id)));
        foreach ($slots as $s) {
            foreach (aufruf($d,$s) as $p) q($d,'INSERT INTO called VALUES (?,?)',array($s['id'],$p));
        }
        if ($slots) q($d,'INSERT INTO frozen VALUES (?)',array($id));
    }

    /** @param array<array-key, mixed> $a */
    function tagAction(array $a): int
    {
        $d = $this->d;
        $day = kalender(val($a,'day'));
        $op = val($a,'op');
        if ($op == 'gast') {
            $r = termin($d,(int) val($a,'id'));
            $reason = val($a,'release') == 'anderweitig' ? 'anderweitig zugesagt' : 'Absage empfangen';
            q($d, 'UPDATE guest_hold SET release=? WHERE rehearsal=? AND person=? AND release IS NULL',
                array($reason,$r['id'],(int) val($a,'person')));
            freigabe($d,$r,'Gastfreigabe: ' . $reason);
        } elseif ($op == 'zusatz') {
            $p = $this->wahl('person',val($a,'person'));
            $start = val($a,'start'); $end = val($a,'end');
            zeitraum($day,$start,$end);
            $art = val($a,'kind') == 'Maske' ? 'Maske' : 'Kostümanprobe';
            if (!$p) throw new DispoFehler('Eine Person für die Bestellung wählen.');
            $fenster = band(array('day'=>$day,'start'=>$start,'end'=>$end));
            if (one($d,'SELECT 1 FROM guest_hold WHERE person=? AND release IS NULL AND a<? AND b>?',
                array($p,$fenster[1],$fenster[0]))) {
                throw new DispoFehler('Die Absage für diese Person ist noch offen.');
            }
            /** @var list<Termin> $proben */
            $proben = zeilen(q($d, "SELECT * FROM rehearsal WHERE status<>'X' AND day BETWEEN date(?,'-1 day') AND date(?,'+1 day')",
                array($day,$day)));
            foreach ($proben as $r) {
                foreach (nummern($d,$r) as $x) {
                    if ($x[0] == $p && schnitt($x[1],$x[2],$fenster[0],$fenster[1])) {
                        throw new DispoFehler('Zusatzbestellung kollidiert mit „' . $r['title'] . '“.');
                    }
                }
            }
            /** @var list<Zeitfenster> $zusatzbestellungen */
            $zusatzbestellungen = zeilen(q($d, "SELECT * FROM auxiliary WHERE person=? AND day BETWEEN date(?,'-1 day') AND date(?,'+1 day')",
                array($p,$day,$day)));
            foreach ($zusatzbestellungen as $x) {
                $b = band($x);
                if (schnitt($b[0],$b[1],$fenster[0],$fenster[1])) throw new DispoFehler('Es gibt bereits eine Zusatzbestellung.');
            }
            q($d, 'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',array($p,$day,$start,$end,$art));
        } elseif ($op == 'mitglied') {
            $p = $this->wahl('person',val($a,'person'));
            if (!$p) throw new DispoFehler('Eine Person für das Ensemble wählen.');
            q($d, 'INSERT OR IGNORE INTO member VALUES (1,?)', array($p));
            /** @var list<Termin> $proben */
            $proben = zeilen(q($d, "SELECT DISTINCT r.* FROM rehearsal r JOIN slot s ON s.rehearsal=r.id
                WHERE s.troupe=1 AND r.status<>'X' AND NOT EXISTS (SELECT 1 FROM frozen f WHERE f.rehearsal=r.id)"));
            foreach ($proben as $r) {
                pruef($d,$r);
            }
        } else {
            if (one($d,'SELECT 1 FROM publication WHERE day=?',array($day))) {
                throw new DispoFehler('Für diesen Tag hängt bereits ein Plan aus.');
            }
            q($d,'INSERT INTO publication VALUES (?)',array($day));
            /** @var list<Termin> $proben */
            $proben = zeilen(q($d,"SELECT * FROM rehearsal WHERE day=? AND status='B'",array($day)));
            foreach ($proben as $r) {
                q($d,'INSERT INTO published VALUES (?,?,?,?,?,?)',array($day,$r['id'],$r['start'],$r['end'],$r['room'],$r['status']));
                $this->festschreiben($r['id']);
                freigabe($d,$r,'Im Tagesplan veröffentlicht');
            }
        }
        return 0;
    }
}
