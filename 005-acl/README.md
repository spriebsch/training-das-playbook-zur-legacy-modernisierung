# Filmarchiv mit Anticorruption Layer

Das Filmarchiv verleiht historische Filmkopien für öffentliche Vorführungen. Die neue Anwendung kann eine Filmkopie reservieren, eine Rückgabe erfassen, verfügbare Filmkopien finden und überfällige Ausleihen auflisten. Beide Anwendungen arbeiten mit demselben Bestand, den das Altprogramm führt.

| Verzeichnis | Namespace unter `spriebsch\filmArchive` | Aufgabe |
|---|---|---|
| `src/Legacy` | `Legacy` | Bestand und Ausleihen im Arbeitsspeicher, Legacy-API mit Positionsarrays, Zahlencodes und numerischen Datumswerten |
| `src/NewSystem` | `NewSystem` | Vier Use Cases und die Schnittstelle `Archive` mit fachlichen Typen |
| `src/AnticorruptionLayer` | `AnticorruptionLayer` | Implementiert `Archive` und übersetzt Aufrufe, Filmformate, Datumswerte und Fehler in beide Richtungen |

`src/run.php` verbindet beide Anwendungen im selben Prozess. Die Demo zeigt, wie das Altprogramm eine Reservierung aus der neuen Anwendung liest. Anschließend erfasst die neue Anwendung die Rückgabe einer bereits ausgegebenen Filmkopie. Dadurch ändern sich sowohl die Verfügbarkeit als auch die Liste der überfälligen Ausleihen. Der Bestand beginnt bei jedem Lauf mit denselben Beispieldaten.

Ausleihzeiträume schließen den ersten und letzten Tag ein. Reservierungen belegen ihren Zeitraum. Ausgegebene Kopien gelten ab dem Tag nach der Rückgabefrist als überfällig. Sobald die Frist verstrichen ist, bleibt eine offene Ausleihe für weitere Reservierungen gesperrt. Ab dem Tag nach der tatsächlichen Rückgabe ist die Kopie wieder verfügbar.

```sh
composer dump-autoload
php src/run.php
phpunit
```

In diesem Repository lässt sich die Testsuite auch mit `php ../refactoring-with-agent/phpunit.phar` starten. Die Unit-Tests in `tests/LegacyArchiveAdapterTest.php` prüfen jede Übersetzung mit einem Testdouble der Legacy-API. Die benannten Datensätze enthalten Legacy- und fachliche Werte direkt nebeneinander. `tests/FilmArchiveTest.php` führt die Use Cases gegen den Legacy-Bestand aus.
