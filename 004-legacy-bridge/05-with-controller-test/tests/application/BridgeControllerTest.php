<?php declare(strict_types=1);

namespace spriebsch\veryOldApplication;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use spriebsch\shinyNewStuff\ShinyNewCalculation;
use spriebsch\shinyNewStuff\ShinyNewStuffBridge;
use spriebsch\shinyNewStuff\SomeService;
use spriebsch\veryOldFramework\View;

#[CoversClass(BridgeController::class)]
#[UsesClass(ShinyNewStuffBridge::class)]
#[UsesClass(ShinyNewCalculation::class)]
#[UsesClass(SomeService::class)]
#[UsesClass(View::class)]
final class BridgeControllerTest extends TestCase
{
    private array $originalArgv;

    protected function setUp(): void
    {
        $this->originalArgv = $GLOBALS['argv'] ?? [];

        // Configure the bridge
        $someService = new SomeService();
        $calculation = new ShinyNewCalculation($someService);
        ShinyNewStuffBridge::configureWith($calculation);
    }

    protected function tearDown(): void
    {
        $GLOBALS['argv'] = $this->originalArgv;

        // Reset ShinyNewStuffBridge static property
        $reflection = new ReflectionClass(ShinyNewStuffBridge::class);
        $property = $reflection->getProperty('new');
        $property->setAccessible(true);
        $property->setValue(null, null);

        // Reset View singleton
        $reflectionView = new ReflectionClass(View::class);
        $instance = $reflectionView->getProperty('instance');
        $instance->setAccessible(true);
        $instance->setValue(null, null);
    }

    public function test_indexAction_sets_expected_data_in_view_with_argv(): void
    {
        $GLOBALS['argv'][1] = 23;

        $controller = new BridgeController();
        $controller->indexAction();

        $view = View::getInstance();
        $this->assertSame(json_encode(['input' => 23, 'result' => 42]) . PHP_EOL, $view->render());
    }

    public function test_indexAction_uses_default_value_when_argv_is_missing(): void
    {
        unset($GLOBALS['argv'][1]);

        $controller = new BridgeController();
        $controller->indexAction();

        $view = View::getInstance();
        // Default value in BridgeController is 23
        $this->assertSame(json_encode(['input' => 23, 'result' => 42]) . PHP_EOL, $view->render());
    }
}
