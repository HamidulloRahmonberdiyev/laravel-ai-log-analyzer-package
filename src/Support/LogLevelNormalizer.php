<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Support;

final class LogLevelNormalizer
{
    public static function toLowerName(mixed $level): string
    {
        if ($level instanceof \UnitEnum) {
            return strtolower($level->name);
        }

        if (is_string($level)) {
            return strtolower($level);
        }

        if (is_int($level)) {
            return match ($level) {
                100 => 'debug',
                200 => 'info',
                250 => 'notice',
                300 => 'warning',
                400 => 'error',
                500 => 'critical',
                550 => 'alert',
                600 => 'emergency',
                default => 'unknown',
            };
        }

        return 'unknown';
    }
}
