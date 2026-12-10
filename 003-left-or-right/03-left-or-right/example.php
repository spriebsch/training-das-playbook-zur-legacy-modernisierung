<?php

use spriebsch\http\FakeHttpRequest;

$request = FakeHttpRequest::get($argv[1]);
RightOrLeft::run($request);

class RightOrLeft
{
    public static function run(HttpRequest $request): void
    {
        $feature = new FancyAndShinyNewFeature;

        if ($feature->canYouDeliver($request->path())) {
            print $feature->process($request);
            return;
        }

        $app = new LegacyApplication($request);
        $app->run();
    }
}

class FancyAndShinyNewFeature
{
    public function canYouDeliver(string $path): bool
    {
        return $path === 'new';
    }

    public function process(HttpRequest $request): string
    {
        return 'Modernizing applications is feasible' . PHP_EOL;
    }
}

class LegacyApplication
{
    private HttpRequest $request;

    public function __construct(HttpRequest $request)
    {
        $this->request = $request;
    }

    public function run(): void
    {
        if ($this->request->path() === 'greeting') {
            print 'Hello World' . PHP_EOL;
            return;
        }

        if ($this->request->path() === 'say-goodbye') {
            print 'Goodbye' . PHP_EOL;
            return;
        }

        print '404' . PHP_EOL;
    }
}
