<?php declare(strict_types=1);

namespace spriebsch\leftOrRight;

use spriebsch\http\FakeHttpRequest;

require __DIR__ . '/../vendor/autoload.php';

$path = $argv[1] ?? '/';
$request = FakeHttpRequest::get($path);
new LegacyApplication($request)->run();
