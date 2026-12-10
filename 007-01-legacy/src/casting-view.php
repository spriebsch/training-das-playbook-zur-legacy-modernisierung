<?php
/**
 * @var PDO $d
 * @var string $day
 * @var string $meldung
 * @var Termin|null $probe
 * @var list<array{id: int, prod: string, name: string, erst: string|null, zweit: string|null, active: int|null, alternate: int|null}> $roles
 */
 dayPicker('/besetzung',$day); ?>
<?php if ($meldung): ?><p class="notice" role="alert"><?= h($meldung) ?></p><?php endif; ?>
<?php if ($probe): ?>
<section>
<h2><?= h($probe['title']) ?></h2>
<p><?= h($probe['day'] . ' · ' . $probe['start'] . ' · ' . sprache($d,$probe)) ?></p>
<?php
$bestellteRollen = zeilen(q($d,'SELECT DISTINCT r.id,r.name FROM slot s JOIN role r ON r.id=s.role WHERE s.rehearsal=? ORDER BY r.name',array($probe['id'])));
foreach ($bestellteRollen as $x):
?>
<?php
$cs = zeilen(q($d,'SELECT DISTINCT p.id,p.name FROM qual q JOIN person p ON p.id=q.person WHERE q.role=? ORDER BY p.name',array($x['id'])));
$cov = one($d,'SELECT person FROM cover WHERE rehearsal=? AND role=?',array($probe['id'],$x['id']));
postTo('/besetzung',$day,$probe['id']);
?>
<input type="hidden" name="role" value="<?= h($x['id']) ?>">
<label><?= h($x['name']) ?> <select name="person"><?php options($cs,$cov['person'] ?? null,'Keine Einzelabdeckung'); ?></select></label>
<button name="op" value="abdeckung">Einzelabdeckung speichern</button></form>
<?php endforeach; ?>
<a href="<?= h(linkTo('/disposition',$probe['day'],$probe['id'])) ?>#termin">Zur Probe</a>
</section>
<?php endif; ?>
<section>
<h2>Stammbesetzung</h2>
<p>Eine Übernahme gilt für betroffene Proben ab <?= h($day) ?>.</p>
<div class="scroll"><table>
<thead><tr><th>Produktion</th><th>Rolle</th><th>Aktiv</th><th>Zweitbesetzung</th><th></th></tr></thead>
<tbody><?php foreach ($roles as $r): ?>
<tr><td><?= h($r['prod']) ?></td><td><?= h($r['name']) ?></td><td><?= h($r['erst'] ?? 'Offen') ?></td><td><?= h($r['zweit'] ?? '–') ?></td>
<td>
<?php postTo('/besetzung',$day); ?><input type="hidden" name="day" value="<?= h($day) ?>"><input type="hidden" name="role" value="<?= h($r['id']) ?>">
<?php if ($r['alternate']): ?><button name="op" value="uebernehmen">Zweitbesetzung übernehmen</button><?php endif; ?>
<?php if ($r['active']): ?><button name="op" value="aufheben">Aktive Besetzung aufheben</button><?php endif; ?>
</form>
</td></tr>
<?php endforeach; ?></tbody>
</table></div>
</section>
<section>
<h2>Proben mit Rollenbestellung am <?= h($day) ?></h2>
<ul>
<?php
$proben = zeilen(q($d,'SELECT DISTINCT r.id,r.title,r.start FROM rehearsal r JOIN slot s ON s.rehearsal=r.id
    WHERE r.day=? AND s.role IS NOT NULL ORDER BY r.start',array($day)));
foreach ($proben as $p):
?>
<li><?= h($p['start']) ?> <a href="<?= h(linkTo('/besetzung',$day,$p['id'])) ?>"><?= h($p['title']) ?></a></li>
<?php endforeach; ?>
</ul>
</section>
