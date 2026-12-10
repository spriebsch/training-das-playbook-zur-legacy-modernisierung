<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class EinzelabdeckungCharakterisierungTest extends TestCase
{
    private const TAG_DER_STELLPROBE = '2026-11-18';

    private string $ordner;
    private PDO $db;

    protected function setUp(): void
    {
        require_once __DIR__ . '/../src/index.php';

        $ordner = sys_get_temp_dir() . '/theater-test-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($ordner, 0700));
        $this->ordner = $ordner;
        putenv('THEATER_DB=' . $this->ordner . '/theater.sqlite');

        exec(
            escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../src/seed.php') . ' --wochen=1',
            $ausgabe,
            $status
        );
        self::assertSame(0, $status, implode(PHP_EOL, $ausgabe));
        $this->db = theaterDb();
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        unset($this->db);
        if (!isset($this->ordner) || !is_dir($this->ordner)) {
            return;
        }

        $dateien = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->ordner, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($dateien as $datei) {
            if (!$datei instanceof SplFileInfo) {
                throw new LogicException('Dateiinformation fehlt.');
            }
            $datei->isDir() ? rmdir($datei->getPathname()) : unlink($datei->getPathname());
        }
        rmdir($this->ordner);
    }

    public function testDecktVampirBeiAktivBesetztemBondAb(): void
    {
        [$status] = $this->abdeckungAbsenden(305, 3, '3');
        self::assertSame(303, $status);
        self::assertSame(3, $this->abdeckung(305, 3));
        self::assertSame(2, $this->aktiveBesetzung(2));
        self::assertSame(null, $this->aktiveBesetzung(3));
        [, $besetzung] = $this->anfrage('/besetzung', ['day' => self::TAG_DER_STELLPROBE, 'id' => '305']);
        self::assertStringContainsString('<option value="3" selected>Marek Wolf</option>', $besetzung);
        [, $brett] = $this->anfrage('/brett', ['day' => self::TAG_DER_STELLPROBE]);
        self::assertStringContainsString('Marek Wolf', $brett);
        [, $aenderungen] = $this->anfrage('/aenderungen');
        self::assertStringContainsString('Einzelabdeckung geändert', $aenderungen);
    }

    public function testErsetztAbdeckungInBestaetigterProbe(): void
    {
        q($this->db, "UPDATE rehearsal SET end='13:10' WHERE id=206");
        self::assertSame(303, $this->abdeckungAbsenden(203, 4, '4')[0]);
        self::assertSame(303, $this->abdeckungAbsenden(203, 4, '5')[0]);
        self::assertSame(5, $this->abdeckung(203, 4));
        self::assertSame(null, $this->abdeckung(301, 4));
        self::assertSame(4, $this->aktiveBesetzung(4));
        self::assertCount(2, $this->journal());
    }

    public function testProtokolliertWiederholung(): void
    {
        self::assertSame(303, $this->abdeckungAbsenden(305, 3, '3')[0]);
        self::assertSame(303, $this->abdeckungAbsenden(305, 3, '3')[0]);
        self::assertSame(3, $this->abdeckung(305, 3));
        self::assertCount(2, $this->journal());
    }

    public function testLehntFehlendeRolleVorFehlenderProbeAb(): void
    {
        $this->abgelehnt(999, 999, '3', 'Rolle nicht gefunden.');
    }

    public function testLehntFehlendeProbeAb(): void
    {
        $this->abgelehnt(999, 3, '3', 'Probe nicht gefunden.');
    }

    public function testLehntRolleAndererProduktionAb(): void
    {
        $this->abgelehnt(305, 4, '4', 'Die Rolle steht in dieser Probe nicht auf dem Plan.');
    }

    public function testLehntRolleOhneBestellungAb(): void
    {
        $this->abgelehnt(305, 2, '2', 'Die Rolle steht in dieser Probe nicht auf dem Plan.');
    }

    public function testVerlangtSprachfreigabeFuerDieProbensprache(): void
    {
        self::assertSame(303, $this->abdeckungAbsenden(301, 4, '4')[0]);
        $this->abgelehnt(301, 4, '5', 'Für diese Rolle fehlt die Sprachfreigabe.');
    }

    public function testVerlangtSprachfreigabeAuchBeiVormerkung(): void
    {
        $this->abgelehnt(305, 3, '2', 'Für diese Rolle fehlt die Sprachfreigabe.');
    }

    public function testVerwirftErsatzBeiKonflikt(): void
    {
        self::assertSame(303, $this->abdeckungAbsenden(203, 4, '4')[0]);
        q($this->db, "INSERT INTO auxiliary(person,day,start,end,kind) VALUES (5,'2026-11-17','13:25','13:40','Maske')");
        $this->abgelehnt(203, 4, '5', 'Nora Stein ist in Maske bestellt.');
        self::assertSame(4, $this->abdeckung(203, 4));
    }

    public function testLehntKollisionDurchMaskenvorlaufAb(): void
    {
        $this->abgelehnt(203, 4, '5', 'Nora Stein kollidiert mit „Vorbereitung im Probenhaus“.');
    }

    public function testVerwirftNeueAbdeckungEinerVormerkungBeiKonflikt(): void
    {
        q($this->db, "INSERT INTO auxiliary(person,day,start,end,kind) VALUES (3,'2026-11-18','09:00','09:15','Maske')");
        $this->abgelehnt(305, 3, '3', 'Marek Wolf ist in Maske bestellt.');
        self::assertSame(null, $this->abdeckung(305, 3));
    }

    public function testSpeichertKonfliktbehafteteAbdeckungFuerAbgesagteProbeMitSprachfreigabe(): void
    {
        $this->abgelehnt(401, 7, '5', 'Für diese Rolle fehlt die Sprachfreigabe.');
        self::assertSame(303, $this->abdeckungAbsenden(401, 7, '8')[0]);
        self::assertSame(8, $this->abdeckung(401, 7));
        self::assertCount(1, $this->journal());
    }

    public function testEntferntAbdeckungBeiLeererAuswahl(): void
    {
        self::assertSame(303, $this->abdeckungAbsenden(305, 3, '3')[0]);
        self::assertSame(303, $this->abdeckungAbsenden(305, 3, '')[0]);
        self::assertSame(null, $this->abdeckung(305, 3));
        self::assertCount(2, $this->journal());
    }

    public function testBehaeltAbdeckungWennDieStammbesetzungNachDemEntfernenKollidiert(): void
    {
        q($this->db, "UPDATE rehearsal SET end='13:10' WHERE id=206");
        self::assertSame(303, $this->abdeckungAbsenden(203, 4, '5')[0]);
        q($this->db, "INSERT INTO auxiliary(person,day,start,end,kind) VALUES (4,'2026-11-17','14:05','14:20','Maske')");

        $this->abgelehnt(203, 4, '', 'Elise Roth ist in Maske bestellt.');
        self::assertSame(5, $this->abdeckung(203, 4));
    }

    #[DataProvider('stammbesetzungNachEntfernen')]
    public function testZeigtBesetzungNachDemEntfernenAmBrett(bool $festgeschrieben, string $bestellung): void
    {
        q($this->db, "UPDATE rehearsal SET end='13:10' WHERE id=206");
        if ($festgeschrieben) {
            q($this->db, 'INSERT INTO frozen_role(rehearsal,role) VALUES (203,4)');
        }

        self::assertSame(303, $this->abdeckungAbsenden(203, 4, '5')[0]);
        self::assertSame('Nora Stein', $this->bestellungAmBrett(203, '2026-11-17'));

        self::assertSame(303, $this->abdeckungAbsenden(203, 4, '')[0]);
        self::assertNull($this->abdeckung(203, 4));
        self::assertSame(4, $this->aktiveBesetzung(4));
        self::assertSame($bestellung, $this->bestellungAmBrett(203, '2026-11-17'));
        self::assertCount(2, $this->journal());
    }

    /** @return array<string, array{bool, string}> */
    public static function stammbesetzungNachEntfernen(): array
    {
        return [
            'offene Bestellung greift auf Stammbesetzung zurück' => [false, 'Elise Roth'],
            'festgeschriebene Bestellung bleibt unbesetzt' => [true, ''],
        ];
    }

    public function testDecktZweiSzenenMitEinemMaskenvorlaufAb(): void
    {
        q($this->db, "UPDATE rehearsal SET end='13:10' WHERE id=206");
        q($this->db, 'UPDATE slot SET a=35,b=50 WHERE id=20301');
        q($this->db, "INSERT INTO slot(rehearsal,scene,role,a,b) VALUES (203,'Erster Auftritt',4,5,20)");

        self::assertSame(303, $this->abdeckungAbsenden(203, 4, '5')[0]);
        self::assertSame(5, $this->abdeckung(203, 4));
        $einsaetze = nummern($this->db, termin($this->db, 203));
        $zeiten = array_map(static function (array $einsatz): array {
            [$person, $beginn, $ende, , , $szene, $art] = $einsatz;
            return [(int) $person, $szene, $art, gmdate('H:i', $beginn * 60), gmdate('H:i', $ende * 60)];
        }, $einsaetze);

        self::assertEqualsCanonicalizing([
            [5, 'Erster Auftritt', 'R', '14:05', '14:20'],
            [5, 'Empfang', 'R', '14:35', '14:50'],
            [5, '', 'M', '13:20', '14:05'],
        ], $zeiten);
    }

    public function testAufgenommeneRolleBrauchtSprachfreigabeAberKeinenLiveEinsatz(): void
    {
        q($this->db, "INSERT INTO auxiliary(person,day,start,end,kind) VALUES (3,'2026-11-18','15:15','15:20','Maske')");
        $this->abgelehnt(304, 6, '3', 'Für diese Rolle fehlt die Sprachfreigabe.');

        q($this->db, "INSERT INTO qual(role,person,lang,mask) VALUES (6,3,'de',10)");
        self::assertSame(303, $this->abdeckungAbsenden(304, 6, '3')[0]);
        self::assertSame(3, $this->abdeckung(304, 6));

        $einsaetze = nummern($this->db, termin($this->db, 304));
        self::assertNotContains(3, array_map('intval', array_column($einsaetze, 0)));
        self::assertSame('Anna Winter', $this->bestellungAmBrett(304, self::TAG_DER_STELLPROBE));
    }

    public function testZweiLiveRollenDuerfenAneinandergrenzenAberNichtUeberlappen(): void
    {
        q($this->db, 'UPDATE role SET active=NULL WHERE id=6');
        q($this->db, 'UPDATE slot SET recorded=0 WHERE id=30402');
        $this->abgelehnt(304, 6, '6', 'Anna Winter hat zwei gleichzeitige Einsätze in dieser Probe.');

        q($this->db, 'UPDATE slot SET a=45,b=50 WHERE id=30402');
        self::assertSame(303, $this->abdeckungAbsenden(304, 6, '6')[0]);
        self::assertSame(6, $this->abdeckung(304, 6));
    }

    #[DataProvider('wegezeiten')]
    public function testGebaeudewechselBrauchtJeNachKostuemGenugZeit(
        bool $kostuem,
        string $zuFrueh,
        string $geradeRechtzeitig
    ): void {
        q($this->db, "INSERT INTO qual(role,person,lang) VALUES (4,12,'de')");
        q($this->db, 'UPDATE slot SET person=NULL,role=4 WHERE id=50701');
        q($this->db, 'UPDATE slot SET costume=? WHERE id=50601', [(int) $kostuem]);
        q($this->db, 'UPDATE rehearsal SET start=? WHERE id=507', [$zuFrueh]);
        $this->abgelehnt(507, 4, '12', 'Lina Hahn kollidiert mit „Hotel, Besprechung“.');

        q($this->db, 'UPDATE rehearsal SET start=? WHERE id=507', [$geradeRechtzeitig]);
        self::assertSame(303, $this->abdeckungAbsenden(507, 4, '12')[0]);
        self::assertSame(12, $this->abdeckung(507, 4));
    }

    /** @return array<string, array{bool, string, string}> */
    public static function wegezeiten(): array
    {
        return [
            'ohne Kostüm' => [false, '14:11', '14:12'],
            'mit Kostüm' => [true, '14:24', '14:25'],
        ];
    }

    public function testOffeneGastabsageBlockiertEinzelabdeckungBisZurGastfreigabe(): void
    {
        $tag = '2026-11-16';
        self::assertSame(303, $this->formularAbsenden('/disposition', $tag, '101', ['op' => 'absagen'])[0]);
        q($this->db, "UPDATE rehearsal SET start='09:30' WHERE id=102");
        $this->abgelehnt(102, 1, '1', 'Beim Gast Klaus Kinski ist eine Absage noch offen.');

        self::assertSame(303, $this->formularAbsenden('/disposition', $tag, '101', [
            'op' => 'gast',
            'person' => '1',
            'release' => 'empfangen',
        ])[0]);
        self::assertSame(303, $this->abdeckungAbsenden(102, 1, '1')[0]);
        self::assertSame(1, $this->abdeckung(102, 1));
    }

    #[DataProvider('montagsfreigaben')]
    public function testKinskiBrauchtAmMontagVorElfEineDispositionsfreigabe(
        string $beginn,
        bool $freigabe,
        bool $erwartetErfolg
    ): void {
        q($this->db, "UPDATE rehearsal SET status='B',start=?,end='11:30',approved=? WHERE id=102", [
            $beginn,
            (int) $freigabe,
        ]);
        if (!$erwartetErfolg) {
            $this->abgelehnt(102, 1, '1', 'Für Klaus Kinski fehlt die Dispositionsfreigabe.');
            return;
        }

        self::assertSame(303, $this->abdeckungAbsenden(102, 1, '1')[0]);
        self::assertSame(1, $this->abdeckung(102, 1));
    }

    /** @return array<string, array{string, bool, bool}> */
    public static function montagsfreigaben(): array
    {
        return [
            '10:59 ohne Freigabe' => ['10:59', false, false],
            '10:59 mit Freigabe' => ['10:59', true, true],
            'genau 11:00 ohne Freigabe' => ['11:00', false, true],
        ];
    }

    public function testKinskiBrauchtNachEinerSzenischenProbeDreissigMinutenAbstand(): void
    {
        q($this->db, "UPDATE rehearsal SET start='10:09' WHERE id=102");
        $this->abgelehnt(102, 1, '1', 'Klaus Kinski kollidiert mit „Besuch bei der Regie“.');

        q($this->db, "UPDATE rehearsal SET start='10:10' WHERE id=102");
        self::assertSame(303, $this->abdeckungAbsenden(102, 1, '1')[0]);
        self::assertSame(1, $this->abdeckung(102, 1));
    }

    public function testWiederansetzenPrueftDieAbdeckungAusDerAbgesagtenProbe(): void
    {
        q($this->db, 'DELETE FROM cover WHERE rehearsal=401 AND role=7');
        self::assertSame(303, $this->abdeckungAbsenden(401, 7, '8')[0]);
        $journal = $this->journal();
        $tag = '2026-11-19';
        $termin = [
            'op' => 'wieder',
            'title' => 'Letzte Vorstellung, erster Durchlauf',
            'start' => '10:00',
            'end' => '11:00',
            'room' => '2',
            'kind' => 'R',
            'order_fixed' => '1',
        ];

        [$status, $seite] = $this->formularAbsenden('/disposition', $tag, '401', $termin);
        self::assertSame(422, $status);
        self::assertStringContainsString('David Stahl kollidiert mit „Letzte Vorstellung, Vorsprechen“.', $seite);
        self::assertSame('X', termin($this->db, 401)['status']);
        self::assertSame(8, $this->abdeckung(401, 7));
        self::assertSame($journal, $this->journal());

        self::assertSame(303, $this->abdeckungAbsenden(401, 7, '7')[0]);
        self::assertSame(303, $this->formularAbsenden('/disposition', $tag, '401', $termin)[0]);
        self::assertSame('B', termin($this->db, 401)['status']);
        self::assertSame(7, $this->abdeckung(401, 7));
        self::assertSame('Mila Kern', $this->bestellungAmBrett(401, $tag));
    }

    public function testVerwendetDieProduktionsspracheWennDieProbeKeineEigeneSpracheHat(): void
    {
        q($this->db, "UPDATE production SET language='en' WHERE id=3");
        $this->abgelehnt(203, 4, '5', 'Für diese Rolle fehlt die Sprachfreigabe.');

        self::assertSame(303, $this->abdeckungAbsenden(203, 4, '4')[0]);
        self::assertSame(4, $this->abdeckung(203, 4));
    }

    /**
     * @param array<string, string> $query
     * @param array<string, string>|null $formular
     * @return array{int, string}
     */
    private function anfrage(string $pfad, array $query = [], ?array $formular = null): array
    {
        ob_start();
        try {
            $anfrage = new Request($pfad, $formular === null ? 'GET' : 'POST', $query, $formular ?? []);
            dispatch($anfrage)->send();
            return [(int) http_response_code(), (string) ob_get_contents()];
        } finally {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            ob_end_clean();
        }
    }

    /**
     * @return array{int, string}
     * @phpstan-impure
     */
    private function abdeckungAbsenden(int $probe, int $rolle, string $person): array
    {
        return $this->formularAbsenden('/besetzung', self::TAG_DER_STELLPROBE, (string) $probe, [
            'op' => 'abdeckung',
            'role' => (string) $rolle,
            'person' => $person,
        ]);
    }

    /**
     * @param array<string, string> $formular
     * @return array{int, string}
     */
    private function formularAbsenden(string $pfad, string $tag, string $probe, array $formular): array
    {
        $this->anfrage($pfad, ['day' => $tag, 'id' => $probe]);
        return $this->anfrage($pfad, [], $formular + [
            'id' => $probe,
            'day' => $tag,
            'return_day' => $tag,
            'token' => val($_SESSION, 'token'),
        ]);
    }

    private function bestellungAmBrett(int $probe, string $tag): string
    {
        [$status, $seite] = $this->anfrage('/brett', ['day' => $tag]);
        self::assertSame(200, $status);
        $dokument = new DOMDocument();
        self::assertTrue($dokument->loadHTML($seite, LIBXML_NOERROR | LIBXML_NOWARNING));
        $xpath = new DOMXPath($dokument);
        $bestellung = $xpath->query("//tr[td/a[contains(@href, 'id=$probe#termin')]]/td[4]");
        self::assertNotFalse($bestellung);
        self::assertCount(1, $bestellung);
        $zelle = $bestellung->item(0);
        self::assertInstanceOf(DOMElement::class, $zelle);
        return trim($zelle->textContent);
    }

    private function aktiveBesetzung(int $rolle): ?int
    {
        $row = one($this->db, 'SELECT active FROM role WHERE id=?', [$rolle]);
        self::assertNotNull($row);
        $person = $row['active'];
        return $person === null ? null : (int) $person;
    }

    private function abdeckung(int $probe, int $rolle): ?int
    {
        $row = one($this->db, 'SELECT person FROM cover WHERE rehearsal=? AND role=?', [$probe, $rolle]);
        return $row === null ? null : (int) $row['person'];
    }

    /** @return list<array<string, int|string|null>> */
    private function journal(): array
    {
        return zeilen(q($this->db, 'SELECT rehearsal,note FROM journal ORDER BY id'));
    }

    private function abgelehnt(int $probe, int $rolle, string $person, string $meldung): void
    {
        $vorher = q($this->db, 'SELECT * FROM cover ORDER BY rehearsal,role')->fetchAll();
        $journal = $this->journal();
        [$status, $seite] = $this->abdeckungAbsenden($probe, $rolle, $person);
        self::assertSame(422, $status);
        self::assertStringContainsString($meldung, $seite);
        self::assertSame($vorher, q($this->db, 'SELECT * FROM cover ORDER BY rehearsal,role')->fetchAll());
        self::assertSame($journal, $this->journal());
    }
}
