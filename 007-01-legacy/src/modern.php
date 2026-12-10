<?php

final class RaumplanService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** @return list<array{room: string, title: string, day: string, start: string, end: string, kind: string}> */
    public function belegungAm(string $day): array
    {
        /** @var list<array{room: string, title: string, day: string, start: string, end: string, kind: string}> $roomPlan */
        $roomPlan = zeilen(q(
            $this->db,
            "SELECT x.name AS room,r.title,r.day,r.start,r.end,r.kind FROM rehearsal r JOIN room x ON r.room=x.id
            WHERE r.status='B' AND (r.day=? OR (r.day=date(?,'-1 day') AND r.end<r.start AND r.end<>'00:00'))
            ORDER BY x.name,r.day,r.start",
            [$day, $day]
        ));
        return $roomPlan;
    }
}

final class AenderungsService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** @return list<array{stamp: string, title: string, note: string}> */
    public function letzteAenderungen(): array
    {
        /** @var list<array{stamp: string, title: string, note: string}> $aenderungen */
        $aenderungen = zeilen(q(
            $this->db,
            'SELECT j.stamp,r.title,j.note FROM journal j JOIN rehearsal r ON r.id=j.rehearsal ORDER BY j.id DESC'
        ));
        return $aenderungen;
    }
}

final class RaumplanController
{
    private RaumplanService $service;

    public function __construct(RaumplanService $service)
    {
        $this->service = $service;
    }

    public function __invoke(Request $request): Response
    {
        $day = kalender(val($request->query(), 'day'));
        $rows = $this->service->belegungAm($day);
        ob_start();
        dayPicker('/raumplan', $day);
        ?>
<section><h2>Bestätigte Proben am <?= h($day) ?></h2>
<div class="scroll"><table>
<thead><tr><th>Raum</th><th>Zeit</th><th>Probe</th></tr></thead>
<tbody><?php foreach ($rows as $row): ?>
<tr><td><?= h($row['room']) ?></td>
<td><?= h($row['day'] === $day ? $row['start'] : 'seit ' . $row['start'] . ' am Vortag') ?>–<?= h($row['end']) ?></td>
<td><?= h($row['title']) ?></td></tr>
<?php endforeach; ?></tbody>
</table></div></section>
        <?php
        return new Response(seite('Raumplan', ob_get_clean(), $day));
    }
}

final class AenderungsController
{
    private AenderungsService $service;

    public function __construct(AenderungsService $service)
    {
        $this->service = $service;
    }

    public function __invoke(Request $request): Response
    {
        $day = kalender(val($request->query(), 'day'));
        $rows = $this->service->letzteAenderungen();
        ob_start();
        ?>
<section>
<?php if (!$rows): ?><p>Es wurden noch keine Änderungen protokolliert.</p><?php endif; ?>
<div class="scroll"><table>
<thead><tr><th>Zeitpunkt (UTC)</th><th>Probe</th><th>Änderung</th></tr></thead>
<tbody><?php foreach ($rows as $row): ?>
<tr><td><?= h($row['stamp']) ?></td><td><?= h($row['title']) ?></td><td><?= h($row['note']) ?></td></tr>
<?php endforeach; ?></tbody>
</table></div></section>
        <?php
        return new Response(seite('Änderungsprotokoll', ob_get_clean(), $day));
    }
}
