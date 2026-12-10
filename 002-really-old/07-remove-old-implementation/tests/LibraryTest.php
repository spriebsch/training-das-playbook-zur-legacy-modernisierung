<?php declare(strict_types=1);

namespace spriebsch\branchByAbstraction;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LibraryTest::class)]
class LibraryTest extends TestCase
{
    public function test_add(): void
    {
        $a = 1;
        $b = 2;

        $this->assertSame($a + $b, Library::add($a, $b));
    }
}
