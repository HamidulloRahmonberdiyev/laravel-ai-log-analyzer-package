<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Infrastructure\Debugging;

final class MigrationBasenameLister
{
    /** @return list<string> */
    public function listBasenames(string $absoluteDirectory, int $limit): array
    {
        $limit = max(0, $limit);
        if ($limit === 0 || ! is_dir($absoluteDirectory)) {
            return [];
        }

        $pattern = rtrim($absoluteDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*.php';
        $files = glob($pattern) ?: [];
        if ($files === []) {
            return [];
        }

        usort($files, static function (string $a, string $b): int {
            $ma = @filemtime($a) ?: 0;
            $mb = @filemtime($b) ?: 0;

            return $mb <=> $ma;
        });

        $out = [];
        foreach ($files as $file) {
            $out[] = basename($file);
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }
}
