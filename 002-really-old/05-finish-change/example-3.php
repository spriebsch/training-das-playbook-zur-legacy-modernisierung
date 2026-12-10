<?php

use spriebsch\branchByAbstraction\Library;

require __DIR__ . '/vendor/autoload.php';

$a = 3;
$b = 4;

print Library::add($a, $b);

print PHP_EOL;
