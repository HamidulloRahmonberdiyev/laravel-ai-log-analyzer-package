<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Support;

/**
 * Escapes text for Telegram HTML parse_mode (&lt; &gt; &amp;).
 */
final class TelegramHtmlEscaper
{
    public static function text(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
