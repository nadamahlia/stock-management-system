<?php

namespace App\Support;

/**
 * Single place where monetary / decimal rounding is defined.
 */
final class Decimal
{
    public const DEFAULT_SCALE = 2;

    public static function round(mixed $value, int $scale = self::DEFAULT_SCALE): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        return number_format((float) $value, $scale, '.', '');
    }
}
