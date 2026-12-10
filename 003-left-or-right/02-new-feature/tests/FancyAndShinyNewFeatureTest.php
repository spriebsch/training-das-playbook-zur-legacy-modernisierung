<?php declare(strict_types=1);

namespace spriebsch\leftOrRight;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use spriebsch\http\FakeHttpRequest;

#[CoversClass(FancyAndShinyNewFeature::class)]
class FancyAndShinyNewFeatureTest extends TestCase
{
    public function test_can_deliver_slash_new(): void
    {
        $feature = new FancyAndShinyNewFeature();

        $this->assertTrue($feature->canYouDeliver('/new'));
    }

    public function test_does_not_deliver_other_paths(): void
    {
        $feature = new FancyAndShinyNewFeature();

        $this->assertFalse($feature->canYouDeliver('/do-not-deliver'));
    }

    public function test_is_feasible(): void
    {
        $request = FakeHttpRequest::get('/new');

        $feature = new FancyAndShinyNewFeature();

        $this->assertSame(
            'Modernizing applications is feasible' . PHP_EOL,
            $feature->process($request)
        );
    }
}
