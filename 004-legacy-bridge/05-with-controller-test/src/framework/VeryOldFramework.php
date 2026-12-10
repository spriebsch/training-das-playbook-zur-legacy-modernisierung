<?php

namespace spriebsch\veryOldFramework;

abstract class VeryOldFramework
{
    public function run(): void
    {
        $controller = $this->routeRequest();

        // The framework always calls the index action to simplify things

        $controller->indexAction();

        print View::getInstance()->render();
    }

    abstract protected function routeRequest(): VeryOldFrameworkController;
}
