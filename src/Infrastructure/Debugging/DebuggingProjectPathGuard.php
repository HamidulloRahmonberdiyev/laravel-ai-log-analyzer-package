<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Infrastructure\Debugging;

use function is_file;
use function is_readable;
use function ltrim;
use function preg_match;
use function realpath;
use function str_contains;
use function str_replace;
use function str_starts_with;
use function strtolower;
use function substr;

/**
 * Ensures we only read project files under the app base path (no path traversal).
 */
final class DebuggingProjectPathGuard
{
    private readonly string $realBase;

    /**
     * @param list<string> $allowedRelativeRoots Empty = allow any path under base except deny rules.
     */
    public function __construct(
        string $basePath,
        private readonly bool $allowVendor,
        private readonly array $allowedRelativeRoots,
        /** @var list<string> */
        private readonly array $extraDeniedPathFragments,
    ) {
        $r = realpath($basePath);
        $this->realBase = $r !== false ? $r : $basePath;
    }

    public function canonicalAllowedFile(string $candidate): ?string
    {
        $candidate = trim($candidate);
        if ($candidate === '') {
            return null;
        }

        $candidate = str_replace('\\', DIRECTORY_SEPARATOR, $candidate);

        if (
            ! str_starts_with($candidate, DIRECTORY_SEPARATOR)
            && ! preg_match('/^[A-Za-z]:' . preg_quote(DIRECTORY_SEPARATOR, '/') . '/', $candidate)
        ) {
            $candidate = $this->realBase . DIRECTORY_SEPARATOR . ltrim($candidate, DIRECTORY_SEPARATOR);
        }

        $real = realpath($candidate);
        if ($real === false || ! is_file($real) || ! is_readable($real)) {
            return null;
        }

        if (! str_starts_with(strtolower($real), strtolower($this->realBase))) {
            return null;
        }

        $rel = substr($real, strlen($this->realBase));
        $rel = ltrim(str_replace('\\', '/', $rel), '/');

        if ($this->allowedRelativeRoots !== []) {
            $ok = false;
            foreach ($this->allowedRelativeRoots as $root) {
                $r = trim(str_replace('\\', '/', (string) $root), '/');
                if ($r === '') {
                    continue;
                }
                if ($rel === $r || str_starts_with($rel, $r . '/')) {
                    $ok = true;
                    break;
                }
            }
            if (! $ok) {
                return null;
            }
        }

        $relLower = strtolower($rel);

        foreach ($this->deniedSegmentChecks($relLower) as $denied) {
            if ($denied) {
                return null;
            }
        }

        foreach ($this->extraDeniedPathFragments as $frag) {
            $f = trim(str_replace('\\', '/', (string) $frag), '/');
            if ($f === '') {
                continue;
            }
            $fl = strtolower($f);
            if ($relLower === $fl || str_starts_with($relLower, $fl . '/') || str_contains($relLower, '/' . $fl . '/')) {
                return null;
            }
        }

        return $real;
    }

    /**
     * @return list<bool> true = deny (caller treats any true as deny)
     */
    private function deniedSegmentChecks(string $relLower): array
    {
        $checks = [];

        $checks[] = str_starts_with($relLower, 'node_modules/')
            || str_contains($relLower, '/node_modules/');
        $checks[] = str_starts_with($relLower, '.git/')
            || str_contains($relLower, '/.git/');
        $checks[] = str_starts_with($relLower, 'storage/')
            || str_contains($relLower, '/storage/');
        $checks[] = str_starts_with($relLower, 'bootstrap/cache/')
            || str_contains($relLower, '/bootstrap/cache/');

        if (! $this->allowVendor) {
            $checks[] = str_starts_with($relLower, 'vendor/')
                || str_contains($relLower, '/vendor/');
        }

        return $checks;
    }
}
