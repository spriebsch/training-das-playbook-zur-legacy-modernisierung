<?php

namespace spriebsch\veryOldFramework;

abstract class VeryOldFrameworkController
{
    private View $view;

    public function getView(): View
    {
        if (!isset($this->view)) {
            $this->view = new View;
        }

        return $this->view;
    }

    protected function getRequest(): Request
    {
        return new Request;
    }
}
