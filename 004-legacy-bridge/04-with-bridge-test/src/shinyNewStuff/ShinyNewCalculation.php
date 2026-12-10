<?php declare(strict_types=1);

namespace spriebsch\shinyNewStuff;

final readonly class ShinyNewCalculation
{
    public function __construct(private SomeService $someService) {}

    public function perform(int $input): array
    {
        return [
            'input' => $input,
            'result' => $this->someService->calculateOutput($input),
        ];
    }
}
