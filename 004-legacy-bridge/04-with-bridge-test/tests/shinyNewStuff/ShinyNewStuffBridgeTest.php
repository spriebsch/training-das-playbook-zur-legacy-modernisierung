<?php declare(strict_types=1);

namespace spriebsch\shinyNewStuff;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(ShinyNewStuffBridge::class)]
#[UsesClass(ShinyNewCalculation::class)]
#[UsesClass(SomeService::class)]
final class ShinyNewStuffBridgeTest extends TestCase
{
    protected function tearDown(): void
    {
        // Reset the static property to avoid side effects between tests
        $reflection = new \ReflectionClass(ShinyNewStuffBridge::class);
        $property = $reflection->getProperty('new');
        $property->setAccessible(true);
        $property->setValue(null, null);
    }

    public function test_performCalculation_throws_exception_if_not_configured(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Bridge not configured');

        ShinyNewStuffBridge::performCalculation(10);
    }

    public function test_performCalculation_works_when_configured(): void
    {
        $someService = new SomeService();
        $calculation = new ShinyNewCalculation($someService);

        ShinyNewStuffBridge::configureWith($calculation);

        $result = ShinyNewStuffBridge::performCalculation(10);

        $this->assertSame([
            'input' => 10,
            'result' => 10,
        ], $result);
    }

    public function test_performCalculation_works_with_42(): void
    {
        $someService = new SomeService();
        $calculation = new ShinyNewCalculation($someService);

        ShinyNewStuffBridge::configureWith($calculation);

        $result = ShinyNewStuffBridge::performCalculation(23);

        $this->assertSame([
                              'input' => 23,
                              'result' => 42,
                          ], $result);
    }
}
