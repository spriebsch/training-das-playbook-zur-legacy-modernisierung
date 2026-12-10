# Probendisposition am Stadttheater

Im Projektverzeichnis `bin/run` ausführen und [das Schwarze Brett](http://127.0.0.1:8080) öffnen. Benötigt werden PHP ab 7.4 sowie die Erweiterungen `sqlite3` und `pdo_sqlite`. Der Server läuft im Vordergrund. Strg+C beendet ihn.

Die vorbereiteten Übungsfälle liegen in der Woche vom 16. bis zum 21. November 2026. Ab dem 23. November folgen weitere Spielwochen mit regulären Proben. Über das Datum lassen sich die einzelnen Probentage öffnen. In der Disposition stehen die Probentermine, Bestellungen und der Aushang zur Bearbeitung. Die Besetzungsansicht zeigt die Stammbesetzung und bietet je Probenlink eine Einzelabdeckung an. Raumplan und Änderungsprotokoll sind über die Navigation erreichbar.

`bin/seed` erzeugt die Daten auch ohne Webserver. Der erste Aufruf legt die Übungswoche und standardmäßig 16 weitere Spielwochen an. Bei einer bestehenden Datenbank behält das Skript die Daten. `bin/seed --reset` setzt sie zurück. Mit `bin/seed --reset --wochen=52` wird der Datenbestand mit 52 zusätzlichen Spielwochen neu erzeugt. Für eine getrennte Übungsgruppe kann `THEATER_DB` auf den absoluten Pfad einer eigenen SQLite-Datei gesetzt werden.

## Übungsauftrag

Rekonstruiert mit KI, welche Geschäftsvorfälle die Anwendung unterstützt. Leitet aus Quellcode, Daten und beobachtetem Verhalten die jeweiligen Regeln ab. Haltet zu jeder Regel auch fest, wann sie greift und wie ihr sie überprüfen könnt. Vergleicht dazu die Disposition, das Schwarze Brett und die Besetzungsansicht.
