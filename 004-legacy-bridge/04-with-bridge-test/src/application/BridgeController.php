<?php

namespace spriebsch\veryOldApplication;

use spriebsch\shinyNewStuff\ShinyNewStuffBridge;
use spriebsch\veryOldFramework\VeryOldFrameworkController;
use spriebsch\veryOldFramework\View;

final class BridgeController extends VeryOldFrameworkController
{
    public function indexAction(): void
    {
        global $argv;

        $value = $argv[1] ?? 23;

        $data = ShinyNewStuffBridge::performCalculation($value);

        View::getInstance()->setData($data);
    }
}
