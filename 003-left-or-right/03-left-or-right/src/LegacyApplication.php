<?php declare(strict_types=1);

namespace spriebsch\leftOrRight;

use spriebsch\http\HttpRequest;

class LegacyApplication
{
    public function __construct(private readonly HttpRequest $request) {}

    public function run(): void
    {
        if ($this->request->path()->asString() === '/') {
            print 'Homepage' . PHP_EOL;
            return;
        }

        if ($this->request->path()->asString() === '/greeting') {
            print 'Hello World' . PHP_EOL;
            return;
        }

        if ($this->request->path()->asString() === '/goodbye') {
            print 'Goodbye' . PHP_EOL;
            return;
        }

        print '404' . PHP_EOL;
    }
}
