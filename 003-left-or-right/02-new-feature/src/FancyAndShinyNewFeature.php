<?php declare(strict_types=1);

namespace spriebsch\leftOrRight;

use spriebsch\http\HttpRequest;

class FancyAndShinyNewFeature
{
    public function canYouDeliver(string $path): bool
    {
        return $path === '/new';
    }

    public function process(HttpRequest $request): string
    {
        return 'Modernizing applications is feasible' . PHP_EOL;
    }
}
