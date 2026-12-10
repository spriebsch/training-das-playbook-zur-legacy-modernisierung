<?php

class Rolle
{
    var $id;
    var $production;
    var $name;
    var $tag;
    var $active;
    var $alternate;
}

class MiniOrm
{
    var $db;

    function __construct($db)
    {
        $this->db = $db;
    }

    function rolle($i)
    {
        $row = one($this->db,'SELECT * FROM role WHERE id=?',array($i));
        if (!$row) throw new DispoFehler('Rolle nicht gefunden.');
        $r = new Rolle;
        foreach ($row as $k => $v) $r->$k = $v;
        return $r;
    }

    function save($r)
    {
        q($this->db,'UPDATE role SET active=?,alternate=? WHERE id=?',array($r->active,$r->alternate,$r->id));
    }
}

class BesetzungController
{
    var $d;
    var $orm;

    function __construct($d)
    {
        $this->d = $d;
        $this->orm = new MiniOrm($d);
    }

    function indexAction($day, $id, $meldung = '')
    {
        $d = $this->d;
        $probe = $id ? one($d,'SELECT * FROM rehearsal WHERE id=?',array($id)) : null;
        $roles = q($d,"SELECT r.*,p.name AS prod,a.name AS erst,b.name AS zweit FROM role r JOIN production p ON p.id=r.production
            LEFT JOIN person a ON a.id=r.active LEFT JOIN person b ON b.id=r.alternate ORDER BY p.id,r.id")->fetchAll();
        ob_start();
        require __DIR__ . '/casting-view.php';
        return seite('Besetzung', ob_get_clean(), $day);
    }

    function wechselAction($a)
    {
        $d = $this->d;
        $r = $this->orm->rolle((int) val($a,'role'));
        $op = val($a,'op');
        $from = kalender(val($a,'day'));
        if ($op == 'abdeckung') {
            $p = termin($d,(int) val($a,'id'));
            if ($p['production'] != $r->production || !one($d,'SELECT 1 FROM slot WHERE rehearsal=? AND role=?',array($p['id'],$r->id))) {
                throw new DispoFehler('Die Rolle steht in dieser Probe nicht auf dem Plan.');
            }
            if (!val($a,'person')) {
                q($d,'DELETE FROM cover WHERE rehearsal=? AND role=?',array($p['id'],$r->id));
            } else {
                $person = (int) val($a,'person');
                if (!one($d,'SELECT 1 FROM qual WHERE role=? AND person=? AND lang=?',array($r->id,$person,sprache($d,$p)))) {
                    throw new DispoFehler('Für diese Rolle fehlt die Sprachfreigabe.');
                }
                q($d,'INSERT INTO cover VALUES (?,?,?) ON CONFLICT(rehearsal,role) DO UPDATE SET person=excluded.person',
                    array($p['id'],$r->id,$person));
            }
            if ($p['status'] != 'X') pruef($d,$p);
            freigabe($d,$p,'Einzelabdeckung geändert');
            return $p['id'];
        }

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

        $probe = q($d,"SELECT DISTINCT t.* FROM rehearsal t JOIN slot s ON s.rehearsal=t.id
            LEFT JOIN cover c ON c.rehearsal=t.id AND c.role=s.role
            WHERE s.role=? AND t.day>=? AND t.status<>'X' AND c.person IS NULL AND NOT EXISTS (SELECT 1 FROM frozen_role f WHERE f.rehearsal=t.id AND f.role=s.role)",
            array($r->id,$from))->fetchAll();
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
