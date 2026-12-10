<?php

namespace spriebsch\veryOldApplication;

use spriebsch\veryOldFramework\VeryOldFramework;
use spriebsch\veryOldFramework\VeryOldFrameworkController;

class VeryOldApplication extends VeryOldFramework
{
    protected function routeRequest(): VeryOldFrameworkController
    {
        // ... Routing stuff ...
        // Imagine the actual routing here.
        // We always return the one controller we are interested in.

        return new BridgeController();
    }
}
