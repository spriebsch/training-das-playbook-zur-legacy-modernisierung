<?php

declare(strict_types=1);

namespace Theater\Besetzung;

use DispoFehler;
use PDO;

final class LegacyEinzelabdeckungSpeicher implements EinzelabdeckungSpeicher
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function inTransaktion(callable $vorgang): void
    {
        schreibe($this->db, $vorgang);
    }

    public function produktionDerRolle(int $rolleId): ?int
    {
        $rolle = one($this->db, 'SELECT production FROM role WHERE id=?', [$rolleId]);
        return $rolle === null ? null : (int) $rolle['production'];
    }

    public function ladeProbe(int $probeId): ?ProbeZurEinzelabdeckung
    {
        /** @var array{production: int, language: string, status: string}|null $probe */
        $probe = one($this->db, 'SELECT production, language, status FROM rehearsal WHERE id=?', [$probeId]);
        if ($probe === null) {
            return null;
        }

        return new ProbeZurEinzelabdeckung(
            (int) $probe['production'],
            sprache($this->db, $probe),
            $probe['status'] === 'X'
        );
    }

    public function istRolleBestellt(int $probeId, int $rolleId): bool
    {
        return one($this->db, 'SELECT 1 FROM slot WHERE rehearsal=? AND role=?', [$probeId, $rolleId]) !== null;
    }

    public function hatSprachfreigabe(int $rolleId, int $personId, string $sprache): bool
    {
        return one(
            $this->db,
            'SELECT 1 FROM qual WHERE role=? AND person=? AND lang=?',
            [$rolleId, $personId, $sprache]
        ) !== null;
    }

    public function speichereAbdeckung(int $probeId, int $rolleId, int $personId): void
    {
        q(
            $this->db,
            'INSERT INTO cover (rehearsal,role,person) VALUES (?,?,?)
                ON CONFLICT(rehearsal,role) DO UPDATE SET person=excluded.person',
            [$probeId, $rolleId, $personId]
        );
    }

    public function entferneAbdeckung(int $probeId, int $rolleId): void
    {
        q($this->db, 'DELETE FROM cover WHERE rehearsal=? AND role=?', [$probeId, $rolleId]);
    }

    public function pruefeDisposition(int $probeId): void
    {
        try {
            pruef($this->db, termin($this->db, $probeId));
        } catch (DispoFehler $fehler) {
            throw new EinzelabdeckungAbgelehnt($fehler->getMessage(), 0, $fehler);
        }
    }

    public function protokolliereAenderung(int $probeId): void
    {
        freigabe($this->db, ['id' => $probeId], 'Einzelabdeckung geändert');
    }
}
