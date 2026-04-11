<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Support;

/**
 * Formats debugging chat text for terminal output (readable sections).
 */
final class DebuggingChatConsolePresenter
{
    /** @var list<string> */
    private const SECTION_PREFIXES = [
        'possible cause:',
        'recent errors show:',
        'check migration:',
    ];

    public static function format(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];

        $out = [
            '',
            '  ╭──────────────────────────────────────────────────────────╮',
            '  │  AI Debugging Assistant                                  │',
            '  ╰──────────────────────────────────────────────────────────╯',
            '',
        ];

        foreach ($lines as $line) {
            $lower = strtolower(ltrim($line));
            $matched = false;
            foreach (self::SECTION_PREFIXES as $prefix) {
                if ($lower === $prefix || str_starts_with($lower, $prefix)) {
                    $out[] = '';
                    $out[] = '  ▶ ' . $line;
                    $matched = true;
                    break;
                }
            }
            if (! $matched) {
                $out[] = '    ' . $line;
            }
        }

        $out[] = '';
        $out[] = '  ' . str_repeat('─', 58);

        return implode("\n", $out);
    }
}
