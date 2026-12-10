<?php

namespace spriebsch\veryOldApplication;

use spriebsch\veryOldFramework\VeryOldFrameworkController;
use spriebsch\veryOldFramework\View;

final class MyController extends VeryOldFrameworkController
{
    public function indexAction(): void
    {
        // ...
        
        View::getInstance()->setData(['message' => 'Hello World!']);
    }
}
