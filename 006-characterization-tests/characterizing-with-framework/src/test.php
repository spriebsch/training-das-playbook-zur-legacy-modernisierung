<?php declare(strict_types=1);

namespace spriebsch\theFluentDeveloper;

use spriebsch\http\FakeHttpRequest;

require __DIR__ . '/../vendor/autoload.php';

$request = FakeHttpRequest::get('/');
$session = new FakeSession;

var_dump(new Application()->test($request, $session));
