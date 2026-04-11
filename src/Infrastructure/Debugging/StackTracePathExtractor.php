<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Infrastructure\Debugging;

/**
 * Pulls .php paths (and optional line numbers) from Laravel/PHP stack traces and log text.
 */
final class StackTracePathExtractor
{
    /**
     * @return list<array{path: string, line: ?int}>
     */
    public function extract(string $text): array
    {
        if (trim($text) === '') {
            return [];
        }

        /** @var array<string, array{path: string, line: ?int}> $byNorm */
        $byNorm = [];

        $patterns = [
            '/#\d+\s+((?:[A-Za-z]:)?[\\\\\/][^\s(]+\.php)(?:\((\d+)\))?/u',
            '/\bat\s+((?:[A-Za-z]:)?[\\\\\/][^\s:]+\.php):(\d+)/u',
            '/\bin\s+((?:[A-Za-z]:)?[\\\\\/][^\s:]+\.php)\s+(?:on\s+)?line\s+(\d+)/iu',
            '/((?:[A-Za-z]:)?[\\\\\/][^\s:]+\.php)\((\d+)\)\s*:/u',
        ];

        foreach ($patterns as $re) {
            $n = preg_match_all($re, $text, $m, PREG_SET_ORDER);
            if ($n === false || $n < 1) {
                continue;
            }
            foreach ($m as $hit) {
                $path = isset($hit[1]) ? trim((string) $hit[1]) : '';
                if ($path === '') {
                    continue;
                }
                $line = isset($hit[2]) && $hit[2] !== '' ? (int) $hit[2] : null;
                if ($line !== null && $line < 1) {
                    $line = null;
                }
                $norm = $this->normalizeKey($path);
                if ($norm === '') {
                    continue;
                }
                if (! isset($byNorm[$norm])) {
                    $byNorm[$norm] = ['path' => $path, 'line' => $line];
                } elseif ($line !== null && $byNorm[$norm]['line'] === null) {
                    $byNorm[$norm]['line'] = $line;
                }
            }
        }

        return array_values($byNorm);
    }

    private function normalizeKey(string $path): string
    {
        $p = str_replace('\\', '/', $path);

        return strtolower($p);
    }
}
