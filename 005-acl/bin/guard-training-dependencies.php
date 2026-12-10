<?php declare(strict_types=1);

if (getenv('TRAINING_ALLOW_INSTALL') !== '1') {
    fwrite(STDERR, "Abbruch: Diese Trainingsübung enthält bereits alle Abhängigkeiten in vendor/.\n"
        . "composer install/update kann mitgelieferte, nicht öffentlich verfügbare Pakete verändern oder entfernen.\n"
        . "Für den Autoloader genügt composer dump.\n"
        . "Bewusst erlauben: TRAINING_ALLOW_INSTALL=1 composer install (bzw. composer update).\n");
    exit(1);
}

fwrite(STDERR, "Warnung: Änderungen an den mitgelieferten Trainingsabhängigkeiten wurden ausdrücklich erlaubt.\n");
