<?php
/**
 * @var string $day
 */

$cc = new SQLite3(theaterFile(), SQLITE3_OPEN_READONLY);
$cc->busyTimeout(5000);
$set = brettAbfrage($cc,"SELECT r.*,x.name AS xname,pp.start AS ab,pp.end AS bis,pp.room AS ort,t.name AS alter_ort
    FROM rehearsal r JOIN room x ON r.room=x.id LEFT JOIN published pp ON pp.rehearsal=r.id AND pp.day=:tag
    LEFT JOIN room t ON t.id=pp.room WHERE (r.day=:tag OR pp.day=:tag) AND (r.status<>'X' OR pp.day=:tag)
    ORDER BY coalesce(pp.start,r.start),r.id", ':tag', $day);
$aus = brettAbfrage($cc, 'SELECT day FROM publication WHERE day=:tag', ':tag', $day);
$published = $aus->fetchArray(SQLITE3_ASSOC);
$aus->finalize();
dayPicker('/brett',$day);
if (!$published) { ?><p>Vorschau. Für diesen Tag wurde noch kein Plan ausgehängt.</p><?php } ?>
<section>
<div class="scroll"><table>
<thead><tr><th>Termin</th><th>Probe</th><th>Raum</th><th>Bestellung</th><th>Status</th></tr></thead>
<tbody>
<?php while ($rr = $set->fetchArray(SQLITE3_ASSOC)) {
    /** @var Termin&array{xname: string, ab: string|null, bis: string|null, ort: int|null, alter_ort: string|null, ...} $rr */
    $alt = $rr['ab'] !== null;
    $state = $rr['status'] == 'X' ? 'Abgesagt' : statusText($rr['status']);
    if ($published && $rr['status']=='B' && !$alt) $state = 'Nachtrag · Neu';
    if ($alt && $rr['status'] != 'X' && ($rr['start'] != $rr['ab'] || $rr['end'] != $rr['bis'] || $rr['room'] != $rr['ort'] || $rr['day'] != $day)) $state = 'Nachtrag · Geändert';
    if ($alt && $rr['status'] == 'X') $state = 'Nachtrag · Abgesagt';
    ?>
<tr><td>
<?php if ($alt && $state != 'Bestätigt'): ?>
<del><?= h($rr['ab']) ?>–<?= h($rr['bis']) ?></del><br>
<?php endif; ?>
<?php if ($rr['status'] != 'X'): if ($rr['day'] != $day) echo h($rr['day']) . ' '; ?>
<?= h($rr['start']) ?>–<?= h($rr['end']) ?>
<?php endif; ?>
</td>
<td><a href="<?= h(linkTo('/disposition',$rr['day'],$rr['id'])) ?>#termin"><?= h($rr['title']) ?></a></td>
<td><?php if ($alt && $rr['room'] != $rr['ort']): ?><del><?= h($rr['alter_ort']) ?></del><br><?php endif; ?><?= h($rr['xname']) ?></td>
<td>
<?php
if ($rr['status'] != 'X') {
    $res = brettAbfrage($cc,"SELECT DISTINCT p.name FROM slot s LEFT JOIN role r ON r.id=s.role
        LEFT JOIN cover c ON c.rehearsal=s.rehearsal AND c.role=s.role
        LEFT JOIN frozen_role fr ON fr.rehearsal=s.rehearsal AND fr.role=s.role
        LEFT JOIN frozen f ON f.rehearsal=s.rehearsal
        JOIN person p ON p.id=coalesce(s.person,c.person,CASE WHEN fr.role IS NULL THEN r.active END)
            OR (s.troupe IS NOT NULL AND ((f.rehearsal IS NOT NULL AND EXISTS (SELECT 1 FROM called a WHERE a.slot=s.id AND a.person=p.id))
                OR (f.rehearsal IS NULL AND EXISTS (SELECT 1 FROM member m WHERE m.troupe=s.troupe AND m.person=p.id)
                AND NOT EXISTS (SELECT 1 FROM exclusion e WHERE e.slot=s.id AND e.person=p.id))))
        WHERE s.rehearsal=:id AND s.recorded=0 ORDER BY p.name", ':id', $rr['id']);
    $ns = [];
    while ($n = $res->fetchArray(SQLITE3_NUM)) {
        /** @var array{string} $n */
        $ns[] = $n[0];
    }
    $res->finalize();
    echo h(implode(', ',$ns));
} ?>
</td><td><?= h($state) ?></td></tr>
<?php } $set->finalize(); ?>
</tbody></table></div>
</section>
