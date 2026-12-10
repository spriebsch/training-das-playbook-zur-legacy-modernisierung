<?php

use spriebsch\branchByAbstraction\Library;

require __DIR__ . '/vendor/autoload.php';

$a = 2;
$b = 3;

print Library::add($a, $b);

print PHP_EOL;
