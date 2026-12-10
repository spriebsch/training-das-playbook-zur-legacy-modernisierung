<?php declare(strict_types=1);

namespace spriebsch\shinyNewStuff;

use RuntimeException;

final class ShinyNewStuffBridge
{
    private static ?ShinyNewCalculation $new = null;

    public static function configureWith(ShinyNewCalculation $new): void
    {
        self::$new = $new;
    }

    public static function performCalculation(int $value): array
    {
        if (!isset(self::$new)) {
            throw new RuntimeException('Bridge not configured');
        }

        return self::$new->perform($value);
    }
}
