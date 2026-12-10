<?php declare(strict_types=1);

namespace spriebsch\leftOrRight;

use spriebsch\http\HttpRequest;

class RightOrLeft
{
    public static function run(HttpRequest $request): void
    {
        $feature = new FancyAndShinyNewFeature;

        if ($feature->canYouDeliver($request->path()->asString())) {
            print $feature->process($request);
            return;
        }

        $app = new LegacyApplication($request);
        $app->run();
    }
}
