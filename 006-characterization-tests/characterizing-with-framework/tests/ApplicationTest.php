<?php declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
class ApplicationTest extends TestCase
{
    public function test_application(): void
    {
        $this->assertTrue(true);
    }
}
