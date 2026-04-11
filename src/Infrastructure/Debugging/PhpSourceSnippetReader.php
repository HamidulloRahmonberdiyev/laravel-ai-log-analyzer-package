<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Infrastructure\Debugging;

use function fclose;
use function feof;
use function fgets;
use function fopen;
use function is_readable;
use function min;
use function sprintf;
use function strlen;
use function substr;

final class PhpSourceSnippetReader
{
    /**
     * Reads a window around $line (1-based) or the start of the file when $line is null.
     */
    public function readSnippet(string $path, ?int $line, int $linesAround, int $maxChars): string
    {
        if (! is_readable($path) || $maxChars <= 0) {
            return '';
        }

        if ($line === null || $line < 1) {
            return $this->readHead($path, $maxChars);
        }

        $half = max(1, (int) floor($linesAround / 2));
        $start = max(1, $line - $half);
        $end = $line + $half;

        $fp = @fopen($path, 'rb');
        if ($fp === false) {
            return '';
        }

        try {
            $n = 0;
            $buf = '';
            while (! feof($fp) && $n < $end) {
                $row = fgets($fp);
                if ($row === false) {
                    break;
                }
                $n++;
                if ($n >= $start) {
                    $buf .= sprintf('%5d | %s', $n, $row);
                    if (strlen($buf) >= $maxChars) {
                        return substr($buf, 0, $maxChars) . "\n… [truncated]";
                    }
                }
            }

            return $buf;
        } finally {
            fclose($fp);
        }
    }

    private function readHead(string $path, int $maxChars): string
    {
        $raw = @file_get_contents($path, false, null, 0, min(2_097_152, $maxChars + 1));
        if ($raw === false) {
            return '';
        }

        if (strlen($raw) > $maxChars) {
            return substr($raw, 0, $maxChars) . "\n… [truncated]";
        }

        return $raw;
    }
}
