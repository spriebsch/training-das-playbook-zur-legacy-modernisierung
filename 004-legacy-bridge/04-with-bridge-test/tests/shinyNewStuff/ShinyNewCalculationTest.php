<?php declare(strict_types=1);

namespace spriebsch\shinyNewStuff;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ShinyNewCalculation::class)]
#[UsesClass(SomeService::class)]
final class ShinyNewCalculationTest extends TestCase
{
    public function test_perform_returns_correct_array(): void
    {
        $someService = new SomeService();

        $calculation = new ShinyNewCalculation($someService);
        $result = $calculation->perform(10);

        $this->assertSame([
            'input' => 10,
            'result' => 10,
        ], $result);
    }

    public function test_perform_returns_correct_array_with_23(): void
    {
        $someService = new SomeService();

        $calculation = new ShinyNewCalculation($someService);
        $result = $calculation->perform(23);

        $this->assertSame([
            'input' => 23,
            'result' => 42,
        ], $result);
    }
}
