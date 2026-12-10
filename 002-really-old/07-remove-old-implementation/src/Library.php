<?php declare(strict_types=1);

namespace spriebsch\branchByAbstraction;

class Library
{
    public static function add(int $a, int $b): int
    {
        return $a + $b;
    }
}
