<?php

declare(strict_types=1);

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Theater\Besetzung\EinzelabdeckungAbgelehnt;
use Theater\Besetzung\EinzelabdeckungFestlegen;
use Theater\Besetzung\EinzelabdeckungHandler;
use Theater\Besetzung\EinzelabdeckungSpeicher;
use Theater\Besetzung\ProbeZurEinzelabdeckung;

require_once __DIR__ . '/../src/einzelabdeckung.php';

final class EinzelabdeckungHandlerTest extends TestCase
{
    private const PROBE = 203;
    private const ROLLE = 4;
    private const PERSON = 5;
    private const PRODUKTION = 3;

    public function testPrueftDieGespeicherteAbdeckungVorDerProtokollierung(): void
    {
        $speicher = $this->speicher();
        $speicher->method('hatSprachfreigabe')->willReturn(true);

        $gespeichertePerson = null;
        $dispositionGeprueft = false;
        $speicher->expects(self::once())->method('speichereAbdeckung')
            ->with(self::PROBE, self::ROLLE, self::PERSON)
            ->willReturnCallback(function (int $probeId, int $rolleId, int $personId) use (&$gespeichertePerson): void {
                $gespeichertePerson = $personId;
            });
        $speicher->expects(self::once())->method('pruefeDisposition')->with(self::PROBE)
            ->willReturnCallback(function () use (&$gespeichertePerson, &$dispositionGeprueft): void {
                self::assertSame(self::PERSON, $gespeichertePerson);
                $dispositionGeprueft = true;
            });
        $speicher->expects(self::once())->method('protokolliereAenderung')->with(self::PROBE)
            ->willReturnCallback(function () use (&$dispositionGeprueft): void {
                self::assertTrue($dispositionGeprueft);
            });

        $this->abdeckungFestlegen($speicher);
    }

    public function testSpeichertAnderePersonFuerDieselbeRolleUndProbe(): void
    {
        $speicher = $this->speicher();
        $speicher->method('hatSprachfreigabe')->willReturn(true);

        $gespeichertePersonen = [];
        $speicher->expects(self::exactly(2))->method('speichereAbdeckung')
            ->with(self::PROBE, self::ROLLE, self::isInt())
            ->willReturnCallback(function (int $probeId, int $rolleId, int $personId) use (&$gespeichertePersonen): void {
                $gespeichertePersonen[] = $personId;
            });

        $this->abdeckungFestlegen($speicher, 4);
        $this->abdeckungFestlegen($speicher);

        self::assertSame([4, self::PERSON], $gespeichertePersonen);
    }

    public function testProtokolliertAuchEineWiederholung(): void
    {
        $speicher = $this->speicher();
        $speicher->method('hatSprachfreigabe')->willReturn(true);
        $speicher->expects(self::exactly(2))->method('protokolliereAenderung')->with(self::PROBE);

        $this->abdeckungFestlegen($speicher);
        $this->abdeckungFestlegen($speicher);
    }

    public function testLehntFehlendeRolleVorFehlenderProbeAb(): void
    {
        $speicher = $this->speicher(['produktionDerRolle' => null, 'ladeProbe' => null]);

        $this->erwarteAblehnungVorDemSpeichern($speicher, 'Rolle nicht gefunden.');
        $this->abdeckungFestlegen($speicher);
    }

    public function testLehntUnbekannteProbeAb(): void
    {
        $speicher = $this->speicher(['ladeProbe' => null]);

        $this->erwarteAblehnungVorDemSpeichern($speicher, 'Probe nicht gefunden.');
        $this->abdeckungFestlegen($speicher);
    }

    public function testLehntRolleAusAndererProduktionAb(): void
    {
        $speicher = $this->speicher(['produktionDerRolle' => 9]);

        $this->erwarteAblehnungVorDemSpeichern($speicher, 'Die Rolle steht in dieser Probe nicht auf dem Plan.');
        $this->abdeckungFestlegen($speicher);
    }

    public function testLehntRolleOhneBestellungAb(): void
    {
        $speicher = $this->speicher(['istRolleBestellt' => false]);

        $this->erwarteAblehnungVorDemSpeichern($speicher, 'Die Rolle steht in dieser Probe nicht auf dem Plan.');
        $this->abdeckungFestlegen($speicher);
    }

    public function testPrueftKonkreteProbensprache(): void
    {
        $speicher = $this->speicher(['ladeProbe' => new ProbeZurEinzelabdeckung(self::PRODUKTION, 'en', false)]);
        $speicher->expects(self::once())->method('hatSprachfreigabe')
            ->with(self::ROLLE, self::PERSON, 'en')->willReturn(false);

        $this->erwarteAblehnungVorDemSpeichern($speicher, 'Für diese Rolle fehlt die Sprachfreigabe.');
        $this->abdeckungFestlegen($speicher);
    }

    public function testGibtDispositionsfehlerWeiterUndProtokolliertNicht(): void
    {
        $speicher = $this->speicher();
        $speicher->method('hatSprachfreigabe')->willReturn(true);
        $konflikt = new EinzelabdeckungAbgelehnt('Nora Stein ist in Maske bestellt.');
        $speicher->expects(self::once())->method('pruefeDisposition')->with(self::PROBE)->willThrowException($konflikt);
        $speicher->expects(self::never())->method('protokolliereAenderung');

        $this->expectExceptionObject($konflikt);
        $this->abdeckungFestlegen($speicher);
    }

    public function testSpeichertAbgesagteProbeOhneDispositionspruefung(): void
    {
        $speicher = $this->speicher(['ladeProbe' => new ProbeZurEinzelabdeckung(self::PRODUKTION, 'de', true)]);
        $speicher->method('hatSprachfreigabe')->willReturn(true);
        $speicher->expects(self::once())->method('speichereAbdeckung')->with(self::PROBE, self::ROLLE, self::PERSON);
        $speicher->expects(self::never())->method('pruefeDisposition');
        $speicher->expects(self::once())->method('protokolliereAenderung')->with(self::PROBE);

        $this->abdeckungFestlegen($speicher);
    }

    public function testPrueftSprachfreigabeAuchBeiAbgesagterProbe(): void
    {
        $speicher = $this->speicher(['ladeProbe' => new ProbeZurEinzelabdeckung(self::PRODUKTION, 'de', true)]);
        $speicher->method('hatSprachfreigabe')->willReturn(false);

        $this->erwarteAblehnungVorDemSpeichern($speicher, 'Für diese Rolle fehlt die Sprachfreigabe.');
        $this->abdeckungFestlegen($speicher);
    }

    public function testEntferntAbdeckungUndPrueftDieDispositionOhneSprachfreigabe(): void
    {
        $speicher = $this->speicher();
        $speicher->expects(self::never())->method('hatSprachfreigabe');
        $speicher->expects(self::once())->method('entferneAbdeckung')->with(self::PROBE, self::ROLLE);
        $speicher->expects(self::once())->method('pruefeDisposition')->with(self::PROBE);
        $speicher->expects(self::once())->method('protokolliereAenderung')->with(self::PROBE);

        $handler = new EinzelabdeckungHandler($speicher);
        $handler->entfernen(self::PROBE, self::ROLLE);
    }

    /** @param array<non-empty-string, mixed> $antworten */
    private function speicher(array $antworten = []): MockObject&EinzelabdeckungSpeicher
    {
        $speicher = $this->createConfiguredMock(EinzelabdeckungSpeicher::class, array_replace([
            'produktionDerRolle' => self::PRODUKTION,
            'ladeProbe' => new ProbeZurEinzelabdeckung(self::PRODUKTION, 'de', false),
            'istRolleBestellt' => true,
        ], $antworten));
        $speicher->method('inTransaktion')->willReturnCallback(static function (callable $vorgang): void {
            $vorgang();
        });
        return $speicher;
    }

    private function abdeckungFestlegen(EinzelabdeckungSpeicher $speicher, int $personId = self::PERSON): void
    {
        $handler = new EinzelabdeckungHandler($speicher);
        $handler->festlegen(new EinzelabdeckungFestlegen(self::PROBE, self::ROLLE, $personId));
    }

    private function erwarteAblehnungVorDemSpeichern(MockObject&EinzelabdeckungSpeicher $speicher, string $meldung): void
    {
        $speicher->expects(self::never())->method('speichereAbdeckung');
        $speicher->expects(self::never())->method('protokolliereAenderung');
        $this->expectException(EinzelabdeckungAbgelehnt::class);
        $this->expectExceptionMessage($meldung);
    }
}
