<?php declare(strict_types=1);

namespace spriebsch\shinyNewStuff;

final readonly class SomeService
{
    public function calculateOutput(int $input): int
    {
        if ($input === 23) {
            return 42;
        }

        return $input;
    }
}
