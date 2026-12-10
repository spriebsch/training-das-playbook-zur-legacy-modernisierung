<?php declare(strict_types=1);

use spriebsch\filmArchive\AnticorruptionLayer\LegacyArchiveAdapter;
use spriebsch\filmArchive\Legacy\LegacyArchive;
use spriebsch\filmArchive\NewSystem\FindAvailableFilmCopies;
use spriebsch\filmArchive\NewSystem\ListOverdueLoans;
use spriebsch\filmArchive\NewSystem\LoanPeriod;
use spriebsch\filmArchive\NewSystem\RecordReturn;
use spriebsch\filmArchive\NewSystem\ReserveFilmCopy;

require dirname(__DIR__) . '/vendor/autoload.php';

$legacy = LegacyArchive::sample();
$archive = new LegacyArchiveAdapter($legacy);
$reserve = new ReserveFilmCopy($archive);
$recordReturn = new RecordReturn($archive);
$availableCopies = new FindAvailableFilmCopies($archive);
$overdueLoans = new ListOverdueLoans($archive);

$today = new DateTimeImmutable('2026-05-06');
$screening = new LoanPeriod(new DateTimeImmutable('2026-05-08'), new DateTimeImmutable('2026-05-09'));

echo "Verfügbare Filmkopien für den 8.–9. Mai 2026\n";

foreach ($availableCopies($screening, $today) as $copy) {
    printf("%s  %s (%s)\n", $copy->inventoryNumber, $copy->title, $copy->format->value);
}

$reservation = $reserve('F-017', $screening, $today);
printf("\nReservierung %d erfasst. Das Altprogramm liest %s.\n", $reservation, json_encode($legacy->read($reservation)));

echo "\nÜberfällige Ausleihen am 6. Mai 2026\n";

foreach ($overdueLoans($today) as $loan) {
    printf("%d  %s (%d Tage überfällig)\n", $loan->loanNumber, $loan->copy->title, $loan->daysOverdue);
}

$recordReturn(41, $today);
printf("\nRückgabe für Ausleihe 41 erfasst. Noch %d überfällige Ausleihen.\n", count($overdueLoans($today)));

echo "\nVerfügbare Filmkopien für denselben Zeitraum nach der Rückgabe\n";

foreach ($availableCopies($screening, $today) as $copy) {
    printf("%s  %s (%s)\n", $copy->inventoryNumber, $copy->title, $copy->format->value);
}
