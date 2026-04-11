<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Infrastructure\Debugging;

use function count;
use function implode;
use function in_array;
use function is_array;
use function max;
use function min;
use function rtrim;
use function sprintf;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;
use function trim;
use function usort;

/**
 * Gathers PHP source snippets from paths mentioned in the log and from related `use` imports (PSR-4).
 */
final class DebuggingCodeContextBuilder
{
    public function __construct(
        private readonly string $basePath,
        private readonly StackTracePathExtractor $stackTracePathExtractor,
        private readonly PhpUseImportsExtractor $phpUseImportsExtractor,
        private readonly PhpSourceSnippetReader $phpSourceSnippetReader,
    ) {
    }

    /**
     * @param array<string, mixed> $dc debugging_chat section from config
     */
    public function build(string $logExcerpt, string $question, array $dc): string
    {
        if (! (bool) ($dc['include_code_from_log'] ?? true)) {
            return '';
        }

        $maxTotal = max(0, (int) ($dc['code_context_max_chars'] ?? 32_000));
        if ($maxTotal === 0) {
            return '';
        }

        $linesAround = max(10, (int) ($dc['code_context_lines_around'] ?? 80));
        $maxFiles = max(1, (int) ($dc['code_context_max_files'] ?? 16));
        $maxFileChars = max(512, (int) ($dc['code_context_max_file_chars'] ?? 14_000));
        $maxRelated = max(0, (int) ($dc['code_context_max_related'] ?? 12));
        $allowVendor = (bool) ($dc['code_context_allow_vendor'] ?? false);
        $scanImports = (bool) ($dc['code_context_scan_imports'] ?? true);
        $scanBytes = max(4096, (int) ($dc['code_context_import_scan_bytes'] ?? 65_536));

        $allowedRoots = $this->normalizeAllowedRoots($dc['code_context_allowed_roots'] ?? []);

        $extraDeny = [];
        $rawDeny = $dc['code_context_extra_deny_paths'] ?? [];
        if (is_array($rawDeny)) {
            foreach ($rawDeny as $d) {
                if (is_string($d) && $d !== '') {
                    $extraDeny[] = $d;
                }
            }
        }

        $guard = new DebuggingProjectPathGuard($this->basePath, $allowVendor, $allowedRoots, $extraDeny);
        $mapper = Psr4ClassToFileMapper::fromComposerJson($this->basePath . DIRECTORY_SEPARATOR . 'composer.json', $this->basePath);

        $combined = trim($logExcerpt) . "\n" . trim($question);
        $hits = $this->stackTracePathExtractor->extract($combined);

        /** @var list<array{path: string, line: ?int, source: string}> $queue */
        $queue = [];
        $seen = [];

        foreach ($hits as $hit) {
            if (count($queue) >= $maxFiles) {
                break;
            }
            $canonical = $guard->canonicalAllowedFile($hit['path']);
            if ($canonical === null) {
                continue;
            }
            if (isset($seen[$canonical])) {
                continue;
            }
            $seen[$canonical] = true;
            $queue[] = ['path' => $canonical, 'line' => $hit['line'], 'source' => 'stack'];
        }

        if ($scanImports && $maxRelated > 0) {
            $related = $this->collectRelatedImports($queue, $mapper, $guard, $maxRelated, $scanBytes, $seen);
            foreach ($related as $path) {
                if (isset($seen[$path])) {
                    continue;
                }
                $seen[$path] = true;
                $queue[] = ['path' => $path, 'line' => null, 'source' => 'import'];
            }
        }

        $parts = [];
        $budget = $maxTotal;

        foreach ($queue as $item) {
            if ($budget <= 0) {
                break;
            }

            $perFile = min($maxFileChars, $budget);
            $snippet = $this->phpSourceSnippetReader->readSnippet(
                $item['path'],
                $item['line'],
                $linesAround,
                $perFile
            );

            if (trim($snippet) === '') {
                continue;
            }

            $label = $item['source'] === 'stack'
                ? 'stack trace'
                : 'related import';
            $parts[] = sprintf(
                "--- %s (%s) — %s ---\n%s",
                $this->relativeToBase($item['path']),
                $label,
                $item['line'] !== null ? ('line ' . $item['line']) : 'full head / no line',
                $snippet
            );

            $budget -= strlen($parts[count($parts) - 1]);
        }

        if ($parts === []) {
            return '';
        }

        return implode("\n\n", $parts);
    }

    /**
     * @param array<mixed> $raw
     * @return list<string>
     */
    private function normalizeAllowedRoots(array $raw): array
    {
        $out = [];
        foreach ($raw as $r) {
            if (is_string($r) && trim($r) !== '') {
                $out[] = trim(str_replace('\\', '/', $r), '/');
            }
        }

        return $out;
    }

    /**
     * @param list<array{path: string, line: ?int, source: string}> $stackQueue
     * @param array<string, true> $alreadySeen
     * @return list<string>
     */
    private function collectRelatedImports(
        array $stackQueue,
        Psr4ClassToFileMapper $mapper,
        DebuggingProjectPathGuard $guard,
        int $maxRelated,
        int $scanBytes,
        array $alreadySeen,
    ): array {
        $candidates = [];

        foreach ($stackQueue as $item) {
            if ($item['source'] !== 'stack') {
                continue;
            }

            $imports = $this->phpUseImportsExtractor->importsFromFile($item['path'], $scanBytes);
            foreach ($imports as $fqcn) {
                $resolved = $mapper->resolveFileForClass($fqcn);
                if ($resolved === null) {
                    continue;
                }
                $ok = $guard->canonicalAllowedFile($resolved);
                if ($ok === null || isset($alreadySeen[$ok])) {
                    continue;
                }
                $p = $this->importPriority($fqcn);
                $candidates[] = ['path' => $ok, 'p' => $p];
            }
        }

        usort($candidates, static fn (array $a, array $b): int => $a['p'] <=> $b['p']);

        $out = [];
        foreach ($candidates as $c) {
            if (count($out) >= $maxRelated) {
                break;
            }
            $path = $c['path'];
            if (in_array($path, $out, true)) {
                continue;
            }
            $out[] = $path;
        }

        return $out;
    }

    private function importPriority(string $fqcn): int
    {
        if (str_starts_with($fqcn, 'App\\')) {
            return 0;
        }
        if (str_starts_with($fqcn, 'Database\\')) {
            return 1;
        }
        if (str_starts_with($fqcn, 'Illuminate\\')) {
            return 4;
        }

        return 2;
    }

    private function relativeToBase(string $absolute): string
    {
        $b = rtrim(str_replace('\\', '/', $this->basePath), '/');
        $a = str_replace('\\', '/', $absolute);

        if (str_starts_with($a, $b . '/')) {
            return substr($a, strlen($b) + 1);
        }

        return $absolute;
    }
}
