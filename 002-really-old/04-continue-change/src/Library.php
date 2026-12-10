<?php declare(strict_types=1);

namespace spriebsch\branchByAbstraction;

class Library
{
    public static function add(int $a, int $b): int
    {
        ob_start();
        require __DIR__ . '/../here-be-dragons.php';
        $result = ob_get_clean();

        return (int) $result;
    }
}
