<?php declare(strict_types=1);

use App\Application;

require __DIR__ . '/../vendor/autoload.php';

$dbFile = __DIR__ . '/../data/db.sqlite';

if (!file_exists($dbFile)) {
    die("Database not found. Please run bin/seed.php first.\n");
}

$app = new Application(sprintf('sqlite:%s', $dbFile));

echo $app->run();
