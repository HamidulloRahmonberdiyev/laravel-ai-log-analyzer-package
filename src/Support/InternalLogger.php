<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Support;

final class InternalLogger
{
    public static function log(string $message): void
    {
        error_log('[ai-log-analyzer] ' . $message);
    }
}
