<?php

use Theater\Besetzung\EinzelabdeckungFestlegen;
use Theater\Besetzung\EinzelabdeckungHandler;

class Rolle
{
    public int $id;
    public int $production;
    public string $name;
    public string $tag;
    public ?int $active;
    public ?int $alternate;
}

class MiniOrm
{
    private PDO $db;

    function __construct(PDO $db)
    {
        $this->db = $db;
    }

    function rolle(int $i): Rolle
    {
        /** @var array{id: int, production: int, name: string, tag: string, active: int|null, alternate: int|null}|null $row */
        $row = one($this->db,'SELECT * FROM role WHERE id=?',array($i));
        if (!$row) throw new DispoFehler('Rolle nicht gefunden.');
        $r = new Rolle;
        $r->id = $row['id'];
        $r->production = $row['production'];
        $r->name = $row['name'];
        $r->tag = $row['tag'];
        $r->active = $row['active'];
        $r->alternate = $row['alternate'];
        return $r;
    }

    function save(Rolle $r): void
    {
        q($this->db,'UPDATE role SET active=?,alternate=? WHERE id=?',array($r->active,$r->alternate,$r->id));
    }
}

class BesetzungController
{
    private PDO $d;
    private MiniOrm $orm;
    private EinzelabdeckungHandler $einzelabdeckung;

    function __construct(PDO $d, EinzelabdeckungHandler $einzelabdeckung)
    {
        $this->d = $d;
        $this->orm = new MiniOrm($d);
        $this->einzelabdeckung = $einzelabdeckung;
    }

    function indexAction(string $day, int $id, string $meldung = ''): string
    {
        $d = $this->d;
        $probe = $id ? one($d,'SELECT * FROM rehearsal WHERE id=?',array($id)) : null;
        $roles = zeilen(q($d,"SELECT r.*,p.name AS prod,a.name AS erst,b.name AS zweit FROM role r JOIN production p ON p.id=r.production
            LEFT JOIN person a ON a.id=r.active LEFT JOIN person b ON b.id=r.alternate ORDER BY p.id,r.id"));
        ob_start();
        require __DIR__ . '/casting-view.php';
        return seite('Besetzung', ob_get_clean(), $day);
    }

    /** @param array<array-key, mixed> $formular */
    public function einzelabdeckungAction(array $formular): int
    {
        $probeId = (int) val($formular, 'id');
        $rolleId = (int) val($formular, 'role');
        $person = val($formular, 'person');
        if ($person === '' || $person === '0') {
            $this->einzelabdeckung->entfernen($probeId, $rolleId);
        } else {
            $this->einzelabdeckung->festlegen(new EinzelabdeckungFestlegen($probeId, $rolleId, (int) $person));
        }

        return $probeId;
    }

    /** @param array<array-key, mixed> $a */
    function wechselAction(array $a): int
    {
        $d = $this->d;
        $r = $this->orm->rolle((int) val($a,'role'));
        $op = val($a,'op');
        $from = kalender(val($a,'day'));

        $bisher = $r->active;
        if ($op == 'uebernehmen') {
            if (!$r->alternate) throw new DispoFehler('Für diese Rolle gibt es keine Zweitbesetzung.');
            $r->active = $r->alternate;
            $r->alternate = $bisher;
        } else {
            if ($r->active && !$r->alternate) $r->alternate = $r->active;
            $r->active = null;
        }
        $this->orm->save($r);

        if (one($d,"SELECT 1 FROM role a JOIN role b ON a.production=b.production
            WHERE a.production=? AND a.tag='B' AND b.tag='V' AND a.active IS NOT NULL AND b.active IS NOT NULL",
            array($r->production))) {
            throw new DispoFehler('James Bond und der Vampir dürfen in dieser Produktion nicht gleichzeitig aktiv besetzt sein.');
        }

        /** @var list<Termin> $probe */
        $probe = zeilen(q($d,"SELECT DISTINCT t.* FROM rehearsal t JOIN slot s ON s.rehearsal=t.id
            LEFT JOIN cover c ON c.rehearsal=t.id AND c.role=s.role
            WHERE s.role=? AND t.day>=? AND t.status<>'X' AND c.person IS NULL AND NOT EXISTS (SELECT 1 FROM frozen_role f WHERE f.rehearsal=t.id AND f.role=s.role)",
            array($r->id,$from)));
        // Keep the cast of the already elapsed performances.
        if ($bisher) {
            q($d, 'INSERT OR IGNORE INTO cover SELECT DISTINCT t.id,s.role,? FROM rehearsal t JOIN slot s ON s.rehearsal=t.id
                WHERE s.role=? AND t.day<? AND NOT EXISTS
                (SELECT 1 FROM frozen_role f WHERE f.rehearsal=t.id AND f.role=s.role)',array($bisher,$r->id,$from));
        } else {
            q($d, 'INSERT OR IGNORE INTO frozen_role SELECT DISTINCT t.id,s.role FROM rehearsal t JOIN slot s ON s.rehearsal=t.id
                WHERE s.role=? AND t.day<?',array($r->id,$from));
        }
        foreach ($probe as $p) {
            if ($r->active && !one($d,'SELECT 1 FROM qual WHERE role=? AND person=? AND lang=?',
                array($r->id,$r->active,sprache($d,$p)))) {
                throw new DispoFehler('Sprachfreigabe fehlt für „' . $p['title'] . '“.');
            }
            pruef($d,$p);
            freigabe($d,$p,'Stammbesetzung geändert');
        }
        return 0;
    }
}
