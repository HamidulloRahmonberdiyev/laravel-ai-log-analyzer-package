<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Infrastructure\Debugging;

final class RecentLogTailReader
{
    /** @param list<string> $absolutePaths */
    public function readTail(array $absolutePaths, int $maxTotalBytes): string
    {
        $paths = array_values(array_filter($absolutePaths, static fn (string $p): bool => $p !== ''));
        if ($paths === [] || $maxTotalBytes <= 0) {
            return '';
        }

        $n = count($paths);
        $perFile = (int) max(512, (int) floor($maxTotalBytes / $n));
        $chunks = [];

        foreach ($paths as $path) {
            $tail = $this->tailOneFile($path, $perFile);
            if ($tail !== '') {
                $chunks[] = '--- ' . $path . " ---\n" . $tail;
            }
        }

        return implode("\n\n", $chunks);
    }

    private function tailOneFile(string $path, int $maxBytes): string
    {
        if ($maxBytes <= 0 || ! is_readable($path)) {
            return '';
        }

        $size = @filesize($path);
        if ($size === false || $size === 0) {
            return '';
        }

        $read = (int) min($size, $maxBytes);
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return '';
        }

        try {
            if ($size > $read) {
                fseek($handle, $size - $read);
            }

            $data = fread($handle, $read);

            return is_string($data) ? $data : '';
        } finally {
            fclose($handle);
        }
    }
}
