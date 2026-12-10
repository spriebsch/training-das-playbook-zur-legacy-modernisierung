<?php

namespace spriebsch\veryOldFramework;

class View
{
    private static ?View $instance = null;
    private array $data = [];

    public static function getInstance(): View
    {
        if (!isset(self::$instance)) {
            self::$instance = new View();
        }

        return self::$instance;
    }

    public function setData(array $data): void
    {
        $this->data = $data;
    }

    public function render(): string
    {
        return json_encode($this->data) . PHP_EOL;
    }
}
