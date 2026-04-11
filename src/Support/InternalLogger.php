<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Support;

/**
 * Avoids Laravel's Log (which would fire MessageLogged and can recurse).
 */
final class InternalLogger
{
    public static function log(string $message): void
    {
        error_log('[ai-log-analyzer] ' . $message);
    }
}
