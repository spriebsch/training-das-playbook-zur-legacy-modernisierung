<?php
/**
 * @var PDO $d
 * @var string $day
 * @var string $meldung
 * @var list<string> $warn
 * @var list<Termin&array{room_name: string, ...}> $rows
 * @var Termin|null $row
 * @var list<array{id: int, name: string}> $people
 * @var list<array{id: int, name: string}> $rooms
 * @var list<array{id: int, name: string}> $prod
 * @var list<array{id: int, name: string}> $props
 * @var list<array{id: int, name: string}> $roles
 * @var list<Bestellung&array{label: string, ...}> $slots
 * @var list<array{rehearsal: int, person: int, name: string, title: string}> $holds
 */
 dayPicker('/disposition',$day); ?>
<?php if ($meldung): ?><p class="notice" role="alert"><?= h($meldung) ?></p><?php endif; ?>
<?php if ($warn): ?>
<section><h2>Pausenhinweise</h2><ul><?php foreach ($warn as $hinweis): ?><li><?= h($hinweis) ?></li><?php endforeach; ?></ul></section>
<?php endif; ?>
<section>
<h2>Proben am <?= h($day) ?></h2>
<div class="scroll"><table>
<thead><tr><th>Zeit</th><th>Probe</th><th>Raum</th><th>Status</th></tr></thead>
<tbody>
<?php foreach ($rows as $list): ?>
<tr><td><?= h($list['start'] . '–' . $list['end']) ?></td>
<td><a href="<?= h(linkTo('/disposition',$day,$list['id'])) ?>#termin"><?= h($list['title']) ?></a></td>
<td><?= h($list['room_name']) ?></td><td><?= h(statusText($list['status'])) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if (!$rows): ?><p>Für dieses Datum gibt es keine Proben.</p><?php endif; ?>
<?php if ($row): ?><a href="<?= h(linkTo('/disposition',$day)) ?>#termin">Neue Probe ansetzen</a><?php endif; ?>
<?php if (!one($d,'SELECT 1 FROM publication WHERE day=?',array($day))): ?>
<?php postTo('/disposition',$day); ?><input type="hidden" name="day" value="<?= h($day) ?>">
<button name="op" value="aushang">Tagesplan aushängen</button></form>
<?php else: ?><p>Der Tagesplan hängt aus. <a href="<?= h(linkTo('/brett',$day)) ?>">Aushang ansehen</a></p><?php endif; ?>
</section>

<section id="termin">
<h2><?= $row ? h($row['title']) : 'Neue Probe' ?></h2>
<?php postTo('/disposition',$day,$row['id'] ?? 0); ?>
<div class="grid">
<label>Titel <input name="title" value="<?= h($row['title'] ?? '') ?>" required maxlength="160"></label>
<label>Produktion
<select name="production" <?= $row ? 'disabled' : '' ?>><?php options($prod,$row['production'] ?? 0); ?></select></label>
<label>Datum <input type="date" name="day" required value="<?= h($row['day'] ?? $day) ?>"></label>
<label>Beginn <input type="time" name="start" required value="<?= h($row['start'] ?? '') ?>"></label>
<label>Ende <input type="time" name="end" required value="<?= h($row['end'] ?? '') ?>"></label>
<label>Raum <select name="room"><?php options($rooms,$row['room'] ?? 0); ?></select></label>
<label>Probenart <select name="kind"><?php options(array(
    array('id'=>'L','name'=>'Leseprobe'), array('id'=>'R','name'=>'Szenische Probe'),
    array('id'=>'T','name'=>'Bühnenprobe mit Aufbau'), array('id'=>'F','name'=>'Fototermin')
),$row['kind'] ?? 'L'); ?></select></label>
<label>Bühnenaufbau <input name="setup" value="<?= h($row['setup'] ?? '') ?>"></label>
<label>Sprache <select name="language"><?php options(array(array('id'=>'de','name'=>'Deutsch'),array('id'=>'en','name'=>'Englisch')),$row['language'] ?? '','Wie Produktion'); ?></select></label>
<label>Inspizienz <select name="insp"><?php options($people,$row['insp'] ?? null,'Offen'); ?></select></label>
<label>Stuntkoordination <select name="stunt_coord"><?php options($people,$row['stunt_coord'] ?? null,'Offen'); ?></select></label>
<label>Originalrequisite <select name="photo_original"><?php options($props,$row['photo_original'] ?? null,'Keine'); ?></select></label>
<?php foreach (array('order_fixed'=>'Reihenfolge der Durchläufe fest','fog'=>'Nebel','cues'=>'Technische Zeichen',
    'barefoot'=>'Barfußszene','stunt'=>'Stuntszene','full_run'=>'Vollständiger Durchlauf','approved'=>'Dispositionsfreigabe') as $key=>$label): ?>
<label class="check"><input type="checkbox" name="<?= h($key) ?>" <?= ($row[$key] ?? ($key == 'order_fixed')) ? 'checked' : '' ?>> <?= h($label) ?></label>
<?php endforeach; ?>
<label class="check"><input type="checkbox" name="override"> Kollidierende Raumvormerkungen freigeben</label>
</div>
<div class="buttons">
<?php if (($row['status'] ?? '') == 'X'): ?>
<button name="op" value="wieder">Wieder ansetzen</button>
<?php else: ?>
<button name="op" value="speichern"><?= $row ? 'Änderungen speichern' : 'Vormerken' ?></button>
<?php if (($row['status'] ?? '') != 'B'): ?><button name="op" value="buchen">Bestätigen</button><?php endif; ?>
<?php if ($row): ?><button name="op" value="absagen" formnovalidate>Absagen</button><?php endif; ?>
<?php endif; ?>
</div>
</form>
</section>
<?php if ($row): ?>
<section>
<h2>Bestellungen</h2>
<p><a href="<?= h(linkTo('/besetzung',$day,$row['id'])) ?>">Besetzung dieser Probe bearbeiten</a></p>
<div class="scroll"><table>
<thead><tr><th>Bestellung</th><th>Durchlauf</th><th>Minuten ab Probenbeginn</th><th>Wiedergabe</th></tr></thead>
<tbody>
<?php foreach ($slots as $s): ?>
<tr>
<td><?= h($s['label']) ?>
<?php if ($s['troupe']): ?>
<br><small><?= h(implode(', ',array_map(function ($id) use ($d) { return personName($d,$id); },aufruf($d,$s)))) ?></small>
<?php endif; ?>
</td>
<td><?= h($s['scene']) ?></td>
<td><?= $s['a'] === null ? 'Gesamte Probe' : h($s['a'] . '–' . $s['b']) ?></td>
<td><?= $s['recorded'] ? 'Aufnahme' : 'Live' ?>
<?php if ($row['status'] != 'X'): ?>
<?php postTo('/disposition',$day,$row['id']); ?>
<input type="hidden" name="slot" value="<?= h($s['id']) ?>">
<?php if ($s['troupe']): ?>
<label>Person <select name="person"><?php options($people,0,'Auswählen'); ?></select></label>
<button name="op" value="nachbestellen">Bestellen</button>
<button name="op" value="gruppen_ausnahme">Ausnehmen</button>
<?php else: ?>
<button name="op" value="aufnahme"><?= $s['recorded'] ? 'Live sprechen' : 'Aufnahme verwenden' ?></button>
<?php endif; ?>
</form>
<?php endif; ?>
</td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if ($row['status'] != 'X'): ?>
<h3>Bestellung hinzufügen</h3>
<?php postTo('/disposition',$day,$row['id']); ?>
<div class="grid">
<label>Rolle <select name="role"><?php options($roles,0,'–'); ?></select></label>
<label>Person <select name="person"><?php options($people,0,'–'); ?></select></label>
<label>Ensemble <select name="troupe"><option value="">–</option><option value="1">Ensemble 1</option></select></label>
<label>Durchlauf <input name="scene"></label>
<label>Ab Minute <input name="a" type="number" min="0" max="1439"></label>
<label>Bis Minute <input name="b" type="number" min="1" max="1439"></label>
<label class="check"><input name="costume" type="checkbox"> Kostümwechsel</label>
<label class="check"><input name="recorded" type="checkbox"> Aufnahme</label>
</div><div class="buttons"><button name="op" value="einsatz">Hinzufügen</button></div></form>
<?php endif; ?>
</section>
<?php endif; ?>

<?php if ($holds): ?><section><h2>Offene Gastabsagen</h2>
<?php foreach ($holds as $g): ?>
<?php postTo('/disposition',$day,$g['rehearsal']); ?>
<input type="hidden" name="day" value="<?= h($day) ?>"><input type="hidden" name="person" value="<?= h($g['person']) ?>">
<label><?= h($g['name'] . ' · ' . $g['title']) ?>
<select name="release"><option value="empfangen">Absage zur Kenntnis genommen</option><option value="anderweitig">Anderweitige Zusage erfasst</option></select></label>
<button name="op" value="gast">Erfassen</button></form>
<?php endforeach; ?>
</section><?php endif; ?>

<section>
<h2>Zusatzbestellung</h2>
<?php postTo('/disposition',$day); ?>
<input type="hidden" name="day" value="<?= h($day) ?>">
<div class="grid">
<label>Person <select name="person" required><?php options($people,0,'Auswählen'); ?></select></label>
<label>Beginn <input type="time" name="start" required></label>
<label>Ende <input type="time" name="end" required></label>
<label>Art <select name="kind"><option>Maske</option><option>Kostümanprobe</option></select></label>
</div>
<div class="buttons"><button name="op" value="zusatz">Bestellen</button></div></form>
<ul>
<?php
$zusatzbestellungen = zeilen(q($d,'SELECT a.*,p.name FROM auxiliary a JOIN person p ON p.id=a.person WHERE a.day=? ORDER BY a.start',array($day)));
foreach ($zusatzbestellungen as $x):
?>
<li><?= h($x['start'] . '–' . $x['end'] . ' · ' . $x['name'] . ' · ' . $x['kind']) ?></li>
<?php endforeach; ?>
</ul>
</section>
<section>
<h2>Ensemble</h2>
<?php postTo('/disposition',$day); ?>
<input type="hidden" name="day" value="<?= h($day) ?>">
<label>Person <select name="person" required><?php options($people,0,'Auswählen'); ?></select></label>
<button name="op" value="mitglied">Ins Ensemble aufnehmen</button></form>
<?php
$mitglieder = zeilen(q($d,'SELECT p.name FROM member m JOIN person p ON p.id=m.person WHERE m.troupe=1 ORDER BY p.name'));
?>
<p><?= h(implode(', ',array_column($mitglieder, 'name'))) ?></p>
</section>
