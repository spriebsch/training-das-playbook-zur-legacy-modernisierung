<?php

declare(strict_types=1);

namespace Theater\Besetzung;

use RuntimeException;

final class EinzelabdeckungFestlegen
{
    private int $probeId;
    private int $rolleId;
    private int $personId;

    public function __construct(int $probeId, int $rolleId, int $personId)
    {
        $this->probeId = $probeId;
        $this->rolleId = $rolleId;
        $this->personId = $personId;
    }

    public function probeId(): int
    {
        return $this->probeId;
    }

    public function rolleId(): int
    {
        return $this->rolleId;
    }

    public function personId(): int
    {
        return $this->personId;
    }
}

final class ProbeZurEinzelabdeckung
{
    private int $produktionId;
    private string $sprache;
    private bool $abgesagt;

    public function __construct(int $produktionId, string $sprache, bool $abgesagt)
    {
        $this->produktionId = $produktionId;
        $this->sprache = $sprache;
        $this->abgesagt = $abgesagt;
    }

    public function gehoertZurProduktion(int $produktionId): bool
    {
        return $this->produktionId === $produktionId;
    }

    public function sprache(): string
    {
        return $this->sprache;
    }

    public function erfordertDispositionspruefung(): bool
    {
        return !$this->abgesagt;
    }
}

final class EinzelabdeckungAbgelehnt extends RuntimeException
{
}

interface EinzelabdeckungSpeicher
{
    /** Führt alle Änderungen des Vorgangs atomar aus. */
    public function inTransaktion(callable $vorgang): void;

    public function produktionDerRolle(int $rolleId): ?int;

    public function ladeProbe(int $probeId): ?ProbeZurEinzelabdeckung;

    public function istRolleBestellt(int $probeId, int $rolleId): bool;

    public function hatSprachfreigabe(int $rolleId, int $personId, string $sprache): bool;

    public function speichereAbdeckung(int $probeId, int $rolleId, int $personId): void;

    public function entferneAbdeckung(int $probeId, int $rolleId): void;

    /** Prüft die Disposition mit der im laufenden Vorgang geänderten Besetzung. */
    public function pruefeDisposition(int $probeId): void;

    public function protokolliereAenderung(int $probeId): void;
}

final class EinzelabdeckungHandler
{
    private EinzelabdeckungSpeicher $speicher;

    public function __construct(EinzelabdeckungSpeicher $speicher)
    {
        $this->speicher = $speicher;
    }

    public function festlegen(EinzelabdeckungFestlegen $command): void
    {
        $this->aendereAbdeckung($command->probeId(), $command->rolleId(), $command->personId());
    }

    public function entfernen(int $probeId, int $rolleId): void
    {
        $this->aendereAbdeckung($probeId, $rolleId, null);
    }

    private function aendereAbdeckung(int $probeId, int $rolleId, ?int $personId): void
    {
        $this->speicher->inTransaktion(function () use ($probeId, $rolleId, $personId): void {
            $probe = $this->pruefeRollenbestellung($probeId, $rolleId);
            if ($personId === null) {
                $this->speicher->entferneAbdeckung($probeId, $rolleId);
            } else {
                $this->speichereMitSprachfreigabe($probeId, $rolleId, $personId, $probe->sprache());
            }

            if ($probe->erfordertDispositionspruefung()) {
                $this->speicher->pruefeDisposition($probeId);
            }

            $this->speicher->protokolliereAenderung($probeId);
        });
    }

    private function pruefeRollenbestellung(int $probeId, int $rolleId): ProbeZurEinzelabdeckung
    {
        $produktionId = $this->speicher->produktionDerRolle($rolleId);
        if ($produktionId === null) {
            throw new EinzelabdeckungAbgelehnt('Rolle nicht gefunden.');
        }

        $probe = $this->speicher->ladeProbe($probeId);
        if ($probe === null) {
            throw new EinzelabdeckungAbgelehnt('Probe nicht gefunden.');
        }

        if (!$probe->gehoertZurProduktion($produktionId) || !$this->speicher->istRolleBestellt($probeId, $rolleId)) {
            throw new EinzelabdeckungAbgelehnt('Die Rolle steht in dieser Probe nicht auf dem Plan.');
        }

        return $probe;
    }

    private function speichereMitSprachfreigabe(int $probeId, int $rolleId, int $personId, string $sprache): void
    {
        if (!$this->speicher->hatSprachfreigabe($rolleId, $personId, $sprache)) {
            throw new EinzelabdeckungAbgelehnt('Für diese Rolle fehlt die Sprachfreigabe.');
        }

        $this->speicher->speichereAbdeckung($probeId, $rolleId, $personId);
    }
}
