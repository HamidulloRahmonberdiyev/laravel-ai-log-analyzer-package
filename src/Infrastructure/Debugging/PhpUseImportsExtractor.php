<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Infrastructure\Debugging;

use function array_unique;
use function array_values;
use function explode;
use function is_readable;
use function max;
use function preg_match_all;
use function preg_split;
use function rtrim;
use function str_contains;
use function strpos;
use function strrpos;
use function substr;
use function trim;

/**
 * Collects FQCNs from leading `use` statements in a PHP file (best-effort, no full parser).
 */
final class PhpUseImportsExtractor
{
    /**
     * @return list<string>
     */
    public function importsFromFile(string $path, int $maxScanBytes): array
    {
        if (! is_readable($path)) {
            return [];
        }

        $chunk = @file_get_contents($path, false, null, 0, max(256, $maxScanBytes));
        if ($chunk === false) {
            return [];
        }

        return $this->parseUseBlock($chunk);
    }

    /**
     * @return list<string>
     */
    public function parseUseBlock(string $phpSource): array
    {
        $out = [];
        if (preg_match_all('/^\s*use\s+(?!function\s|const\s)([^;]+);/mi', $phpSource, $matches) < 1) {
            return [];
        }

        foreach ($matches[1] as $group) {
            $group = trim((string) $group);
            if ($group === '') {
                continue;
            }

            if (str_contains($group, '{')) {
                $this->parseBraceGroup($group, $out);

                continue;
            }

            $fqcn = $this->stripAlias($group);
            if ($fqcn !== '') {
                $out[] = $fqcn;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * @param list<string> $out
     */
    private function parseBraceGroup(string $group, array &$out): void
    {
        $open = strpos($group, '{');
        $close = strrpos($group, '}');
        if ($open === false || $close === false || $close <= $open) {
            return;
        }

        $prefix = rtrim(trim(substr($group, 0, $open)), '\\');
        $inner = substr($group, $open + 1, $close - $open - 1);
        foreach (explode(',', $inner) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $name = $this->stripAlias($part);
            if ($name === '') {
                continue;
            }
            if (str_contains($name, '\\')) {
                $out[] = $name;
            } else {
                $out[] = $prefix . '\\' . $name;
            }
        }
    }

    private function stripAlias(string $declaration): string
    {
        $s = trim($declaration);
        if ($s === '') {
            return '';
        }

        if (preg_match('/\s+as\s+/i', $s)) {
            $parts = preg_split('/\s+as\s+/i', $s, 2);
            $s = trim((string) ($parts[0] ?? ''));
        }

        return trim($s, '\\');
    }
}
