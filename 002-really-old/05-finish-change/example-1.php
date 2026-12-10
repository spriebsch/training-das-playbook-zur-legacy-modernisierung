<?php

use spriebsch\branchByAbstraction\Library;

require __DIR__ . '/vendor/autoload.php';

$a = 1;
$b = 2;

print Library::add($a, $b);

print PHP_EOL;
