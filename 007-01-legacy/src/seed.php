<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/db.php';

/** @var int $phpVersion */
$phpVersion = PHP_VERSION_ID;
if ($phpVersion < 70400 || !extension_loaded('pdo_sqlite') || !extension_loaded('sqlite3')) {
    fwrite(STDERR, "PHP ab 7.4 mit sqlite3 und pdo_sqlite wird benötigt.\n");
    exit(1);
}

$reset = false;
$wochen = 16;
foreach (array_slice($argv ?? [],1) as $arg) {
    if ($arg === '--reset') {
        $reset = true;
    } elseif (preg_match('/^--wochen=([0-9]{1,3})$/D',$arg,$match) && (int) $match[1] >= 1 && (int) $match[1] <= 104) {
        $wochen = (int) $match[1];
    } else {
        fwrite(STDERR, "Aufruf: bin/seed [--reset] [--wochen=1..104]\n");
        exit(2);
    }
}

/** @param list<int|string|null> $values */
function fixtureInsert(PDO $db, string $table, array $values): void
{
    $params = implode(',', array_fill(0, count($values), '?'));
    q($db, "INSERT INTO $table VALUES ($params)", $values);
}

/**
 * @param array{int, string, int, string, string, string, int, string, string} $values
 * @param array<string, int|string|null> $options
 */
function fixtureRehearsal(PDO $db, array $values, array $options = []): void
{
    $row = array_combine(array('id','title','production','day','start','end','room','status','kind'), $values);
    $row = array_merge($row, $options);
    $params = implode(',', array_fill(0, count($row), '?'));
    q($db, 'INSERT INTO rehearsal (' . implode(',', array_keys($row)) . ") VALUES ($params)", array_values($row));
}

function spielwoche(PDO $db): void
{
    foreach (array(
        array(1, 'Hauptbühne', 1, 1, 1, 0), array(2, 'Probebühne', 1, 1, 0, 0),
        array(3, 'Studiobühne', 1, 0, 1, 1), array(4, 'Probenhaus', 2, 0, 1, 0),
        array(5, 'Lesesaal', 1, 0, 0, 0), array(6, 'Fotostudio', 1, 0, 0, 0),
    ) as $x) fixtureInsert($db, 'room', $x);
    foreach (array(
        array(1, 'Der Besuch', 'de'), array(2, 'Im Geheimdienst der Nacht', 'de'),
        array(3, 'Das Hotel am Meer', 'de'), array(4, 'Zimmer mit Aussicht', 'de'),
        array(5, 'Die Vermessung der Stadt', 'de'), array(6, 'Die letzte Vorstellung', 'de'),
    ) as $x) fixtureInsert($db, 'production', $x);
    foreach (array(
        array(1,'Klaus Kinski',1), array(2,'Jan Berg',0), array(3,'Marek Wolf',0),
        array(4,'Elise Roth',0), array(5,'Nora Stein',0), array(6,'Anna Winter',0),
        array(7,'Mila Kern',0), array(8,'David Stahl',1), array(9,'Samir Keller',0),
        array(10,'Derya Blum',0), array(11,'Theo König',0), array(12,'Lina Hahn',0),
        array(13,'Alex Jung',0), array(14,'Eva Kraft',0),
    ) as $x) fixtureInsert($db, 'person', $x);
    foreach (array(
        array(1,1,'Der Besucher','',1,null), array(2,2,'James Bond','B',2,null),
        array(3,2,'Vampir','V',null,3), array(4,3,'Hotelchefin','',4,5),
        array(5,4,'Mieterin','',6,null), array(6,4,'Stimme aus dem Radio','',6,null),
        array(7,6,'Der Souffleur','',8,7),
    ) as $x) fixtureInsert($db, 'role', $x);
    foreach (array(
        array(1,1,'de',0), array(2,2,'de',0), array(3,3,'de',0),
        array(4,4,'de',5), array(4,4,'en',5), array(4,5,'de',45),
        array(5,6,'de',0), array(6,6,'de',0), array(7,8,'de',0), array(7,7,'de',0),
    ) as $x) fixtureInsert($db, 'qual', $x);
    foreach (array(array(1,11),array(1,12),array(1,13)) as $x) fixtureInsert($db, 'member', $x);

    fixtureInsert($db, 'prop', array(1, 'Nudel für Motiv 17'));
    fixtureInsert($db, 'admission', array('2026-11-19','18:15','19:00'));

    fixtureRehearsal($db, array(101,'Besuch bei der Regie',1,'2026-11-16','09:00','09:40',2,'B','R'), array('approved'=>1));
    fixtureRehearsal($db, array(102,'Lesung mit Gast',1,'2026-11-16','09:45','10:15',5,'V','L'));
    fixtureRehearsal($db, array(110,'Vermessung, zweiter Teil',5,'2026-11-16','13:00','14:30',2,'B','R'));
    fixtureRehearsal($db, array(111,'Ensemble, erste Stellprobe',5,'2026-11-16','15:00','16:00',3,'B','R'));
    fixtureRehearsal($db, array(112,'Raumfassung',5,'2026-11-16','16:20','17:00',3,'V','T'), array('setup'=>'Studioversion'));
    fixtureRehearsal($db, array(113,'Ensemble, Anschluss',5,'2026-11-16','18:00','19:00',3,'V','T'), array('setup'=>'Große Fassung','cues'=>1));
    fixtureRehearsal($db, array(114,'Vermessung, Lesung',5,'2026-11-16','13:00','13:45',5,'V','L'));

    fixtureRehearsal($db, array(201,'Zimmer, zweites Bild',4,'2026-11-17','10:00','11:00',2,'V','R'), array('barefoot'=>1));
    fixtureRehearsal($db, array(202,'Geheimdienst, Treppenszene',2,'2026-11-17','11:00','12:00',1,'V','T'), array('stunt'=>1,'full_run'=>1,'setup'=>'Treppe'));
    fixtureRehearsal($db, array(203,'Hotel, szenischer Durchlauf',3,'2026-11-17','14:00','15:00',4,'B','R'));
    fixtureRehearsal($db, array(204,'Lesesaal vormittags',6,'2026-11-17','10:00','10:45',5,'V','L'));
    fixtureRehearsal($db, array(205,'Lesesaal, interne Probe',5,'2026-11-17','10:15','10:40',5,'V','L'));
    fixtureRehearsal($db, array(206,'Vorbereitung im Probenhaus',3,'2026-11-17','13:05','13:45',4,'B','L'));
    fixtureRehearsal($db, array(207,'Einrichtung Treppe',2,'2026-11-17','11:30','12:15',3,'B','R'));

    fixtureRehearsal($db, array(301,'Hotel, Gastspielfassung',3,'2026-11-18','10:00','11:00',4,'B','L'), array('language'=>'en'));
    fixtureRehearsal($db, array(302,'Zimmer, Pressebild',4,'2026-11-18','11:00','12:00',6,'B','F'), array('photo_original'=>1));
    fixtureRehearsal($db, array(303,'Zimmer, zweites Pressebild',4,'2026-11-18','11:30','12:15',3,'V','F'), array('photo_original'=>1));
    fixtureRehearsal($db, array(304,'Zimmer, Radioeinspielung',4,'2026-11-18','15:00','16:00',2,'V','R'));
    fixtureRehearsal($db, array(305,'Geheimdienst, Stellprobe',2,'2026-11-18','09:00','09:45',1,'V','R'));
    fixtureRehearsal($db, array(306,'Zimmer, Stellprobe',4,'2026-11-18','11:35','12:05',5,'V','R'), array('photo_original'=>1));

    fixtureRehearsal($db, array(401,'Letzte Vorstellung, erster Durchlauf',6,'2026-11-19','10:00','11:00',2,'X','R'), array('previous_status'=>'B'));
    fixtureRehearsal($db, array(402,'Letzte Vorstellung, Vorsprechen',6,'2026-11-19','10:20','11:00',4,'B','L'));
    fixtureRehearsal($db, array(403,'Lesung auf der Hauptbühne',5,'2026-11-19','17:35','18:14',1,'B','L'));
    fixtureRehearsal($db, array(404,'Lesung auf der Probebühne',5,'2026-11-19','18:20','18:45',2,'V','L'));
    fixtureRehearsal($db, array(405,'Letzte Vorstellung, Besprechung',6,'2026-11-19','15:00','15:45',2,'B','L'));
    fixtureRehearsal($db, array(406,'Leseprobe mit Gast',1,'2026-11-19','15:15','16:00',5,'V','L'));

    fixtureRehearsal($db, array(501,'Zimmer, Nachtprobe',4,'2026-11-20','23:35','00:30',3,'B','T'), array('setup'=>'Wohnung','fog'=>1));
    fixtureRehearsal($db, array(502,'Vermessung, Vormittag',5,'2026-11-20','10:00','11:00',2,'B','L'));
    fixtureRehearsal($db, array(503,'Vermessung, Mittag',5,'2026-11-20','11:45','12:45',2,'B','L'));
    fixtureRehearsal($db, array(504,'Hotel, Aufbau',3,'2026-11-20','15:00','16:00',3,'B','T'), array('setup'=>'Studioversion'));
    fixtureRehearsal($db, array(505,'Hotel, Anschluss',3,'2026-11-20','16:00','17:00',3,'V','T'), array('setup'=>'Studioversion'));
    fixtureRehearsal($db, array(506,'Hotel, Besprechung',3,'2026-11-20','13:30','14:00',4,'B','L'));
    fixtureRehearsal($db, array(507,'Hotel, Lesung',3,'2026-11-20','14:12','14:35',5,'V','L'));

    fixtureRehearsal($db, array(601,'Zimmer, Frühschicht',4,'2026-11-21','00:45','01:40',3,'V','T'), array('setup'=>'Wohnung'));
    fixtureRehearsal($db, array(602,'Zimmer, Lesefassung',4,'2026-11-21','01:00','01:35',3,'V','L'));

    foreach (array(
        array(10101,101,'',1,null,null,null,null,0,0), array(10201,102,'',1,null,null,null,null,0,0),
        array(11001,110,'Dritter Durchlauf',null,13,null,75,90,0,0),
        array(11101,111,'Ensemble',null,null,1,null,null,0,0),
        array(11401,114,'Lesung',null,13,null,null,null,0,0),
        array(20101,201,'Bild 2',5,null,null,null,null,0,0),
        array(20201,202,'Treppe',2,null,null,null,null,1,0),
        array(20301,203,'Empfang',4,null,null,null,null,0,0),
        array(20601,206,'Lesung',null,5,null,null,null,0,0),
        array(20701,207,'Einrichtung',null,10,null,null,null,0,0),
        array(30101,301,'Empfang',4,null,null,null,null,0,0),
        array(30401,304,'Bild 1',5,null,null,5,45,0,0), array(30402,304,'Bild 1',6,null,null,15,20,0,1),
        array(30501,305,'Bild 3',3,null,null,null,null,0,0),
        array(40101,401,'Durchlauf',7,null,null,null,null,0,0),
        array(40201,402,'Vorsprechen',null,8,null,null,null,0,0),
        array(40301,403,'Lesung',null,14,null,null,null,0,0), array(40401,404,'Lesung',null,14,null,null,null,0,0),
        array(40501,405,'Lesung',null,1,null,null,null,0,0), array(40601,406,'Lesung',null,1,null,null,null,0,0),
        array(50201,502,'Lesung',null,11,null,null,null,0,0), array(50301,503,'Lesung',null,11,null,null,null,0,0),
        array(50601,506,'Lesung',null,12,null,null,null,0,0), array(50701,507,'Lesung',null,12,null,null,null,0,0),
    ) as $x) fixtureInsert($db, 'slot', $x);

    fixtureInsert($db, 'cover', array(401,7,8));
    fixtureInsert($db, 'frozen_role', array(401,7));
    fixtureInsert($db, 'exclusion', array(11101,12));
    fixtureInsert($db, 'frozen', array(111));
    fixtureInsert($db, 'called', array(11101,11));
    fixtureInsert($db, 'publication', array('2026-11-16'));
    $db->exec("INSERT INTO published SELECT day,id,start,end,room,status FROM rehearsal WHERE day='2026-11-16' AND status='B'");
}

function spielbetrieb(PDO $db, int $wochen): void
{
    $betiteln = array('Besuch','Geheimdienst','Hotel','Zimmer','Vermessung','Vorstellung');
    $nummern = array('Erster Durchlauf','Szenische Arbeit','Zweite Lesung','Anschlussprobe','Wiederholung','Textarbeit');
    $personen = array(2,3,4,5,6,7,9,10,11,12,13,14);
    $termine = array(array('09:30','10:45'),array('13:00','14:15'),array('16:30','17:45'));
    for ($w = 0; $w < $wochen; $w++) {
        for ($tag = 0; $tag < 6; $tag++) {
            $day = gmdate('Y-m-d',strtotime('2026-11-23 UTC') + 86400 * ($w * 7 + $tag));
            foreach ($termine as $folge => $zeit) {
                for ($i = 0; $i < 6; $i++) {
                    $id = 1000 + $w * 108 + $tag * 18 + $folge * 6 + $i;
                    $prod = ($i + $tag + $w) % 6;
                    $art = $folge == 2 && $i < 3 ? 'T' : ($folge == 0 ? 'L' : 'R');
                    $status = (($w + $tag + $i + $folge) % 7 == 0) ? 'V' : 'B';
                    fixtureRehearsal($db,array($id,$betiteln[$prod] . ' · ' . $nummern[($tag + $folge + $i) % 6],
                        $prod + 1,$day,$zeit[0],$zeit[1],$i + 1,$status,$art),
                        $art == 'T' ? array('setup'=>'Bühnenfassung','fog'=>(int) ($i == 2 && $tag == 4)) : array());
                    $p = ($i * 2 + $w + $tag) % 12;
                    fixtureInsert($db,'slot',array(100000 + $id * 2,$id,'Erster Durchlauf',null,$personen[$p],null,0,45,0,0));
                    fixtureInsert($db,'slot',array(100001 + $id * 2,$id,'Zweiter Durchlauf',null,$personen[($p + 1) % 12],null,30,70,0,0));
                }
            }
        }
    }
}

try {
    $dir = dirname(theaterFile());
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Das Datenverzeichnis konnte nicht angelegt werden.');
    }
    $db = theaterDb();
    $angelegt = schreibe($db, function () use ($db, $reset, $wochen) {
        $version = (int) (one($db, 'PRAGMA user_version')['user_version'] ?? 0);
        if ($version === 1 && !$reset) return false;
        if ($version !== 0 && $version !== 1) throw new RuntimeException('Unbekannter Datenbankstand.');
        if ($version === 0 && (one($db, "SELECT count(*) AS anzahl FROM sqlite_master WHERE type='table'")['anzahl'] ?? 0)) {
            throw new RuntimeException('Die Datenbankdatei gehört zu einer anderen Anwendung.');
        }
        if ($version === 1) {
            foreach (explode(' ', 'journal published publication guest_hold auxiliary called frozen exclusion frozen_role cover slot rehearsal prop member qual role person production admission room') as $table) {
                $db->exec("DROP TABLE $table");
            }
        }
        $schema = file_get_contents(__DIR__ . '/schema.sql');
        if ($schema === false) {
            throw new RuntimeException('Das Datenbankschema konnte nicht gelesen werden.');
        }
        $db->exec($schema);
        spielwoche($db);
        spielbetrieb($db,$wochen);
        $db->exec('PRAGMA user_version=1');
        return true;
    });
    $anzahl = one($db, 'SELECT count(*) AS anzahl FROM rehearsal')['anzahl'] ?? 0;
    printf("%s (%d Proben).\n", $angelegt ? 'Spieldaten erzeugt' : 'Vorhandene Spieldaten geladen', $anzahl);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
