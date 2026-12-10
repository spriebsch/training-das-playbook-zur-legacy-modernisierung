<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

if (class_exists(TestCase::class)) {
    return;
}

$autoloaders = [
    getenv('PHPUNIT_AUTOLOAD'),
    __DIR__ . '/../vendor/autoload.php',
    '/opt/php-devbox/tools/phpunit/vendor/autoload.php',
    __DIR__ . '/../phpunit.phar',
];

foreach ($autoloaders as $autoloader) {
    if ($autoloader !== false && is_file($autoloader)) {
        require_once $autoloader;
        if (class_exists(TestCase::class)) {
            return;
        }
    }
}

throw new RuntimeException('PHPUnit is required to analyse tests. Set PHPUNIT_AUTOLOAD to its Composer autoloader or PHAR.');
