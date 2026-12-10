<?php declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Application;

$dbFile = __DIR__ . '/../data/db.sqlite';

if (!is_dir(dirname($dbFile))) {
    mkdir(dirname($dbFile), 0777, true);
}

if (file_exists($dbFile)) {
    unlink($dbFile);
}

$app = new Application(sprintf('sqlite:%s', $dbFile));

$app->execute('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT)');
$app->execute("INSERT INTO users (name, email) VALUES ('Alice', 'alice@example.com')");
$app->execute("INSERT INTO users (name, email) VALUES ('Bob', 'bob@example.com')");
$app->execute("INSERT INTO users (name, email) VALUES ('Charlie', 'charlie@example.com')");

echo "Database seeded successfully.\n";
