<?php declare(strict_types=1);

namespace spriebsch\shinyNewStuff;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SomeService::class)]
final class SomeServiceTest extends TestCase
{
    private SomeService $service;

    protected function setUp(): void
    {
        $this->service = new SomeService();
    }

    public function test_calculateOutput_returns_42_when_input_is_23(): void
    {
        $this->assertSame(42, $this->service->calculateOutput(23));
    }

    public function test_calculateOutput_returns_input_otherwise(): void
    {
        $this->assertSame(1, $this->service->calculateOutput(1));
        $this->assertSame(100, $this->service->calculateOutput(100));
    }
}
