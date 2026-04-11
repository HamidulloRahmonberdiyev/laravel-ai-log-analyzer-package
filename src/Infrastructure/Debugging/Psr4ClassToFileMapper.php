<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Infrastructure\Debugging;

use function array_merge;
use function is_array;
use function is_readable;
use function is_string;
use function str_ends_with;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * Resolves FQCN to file paths using the host app's composer.json PSR-4 map.
 */
final class Psr4ClassToFileMapper
{
    /**
     * @param array<string, string> $prefixToRelativeDir longest prefix first (key = namespace prefix with trailing \\)
     */
    public function __construct(
        private readonly string $basePath,
        private readonly array $prefixToRelativeDir,
    ) {
    }

    public static function fromComposerJson(string $composerJsonPath, string $basePath): self
    {
        if (! is_readable($composerJsonPath)) {
            return new self($basePath, []);
        }

        $raw = @file_get_contents($composerJsonPath);
        if ($raw === false) {
            return new self($basePath, []);
        }

        try {
            /** @var mixed $json */
            $json = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return new self($basePath, []);
        }

        if (! is_array($json)) {
            return new self($basePath, []);
        }

        $autoload = is_array($json['autoload'] ?? null) ? $json['autoload'] : [];
        $autoloadDev = is_array($json['autoload-dev'] ?? null) ? $json['autoload-dev'] : [];
        $psr4 = array_merge(
            is_array($autoload['psr-4'] ?? null) ? $autoload['psr-4'] : [],
            is_array($autoloadDev['psr-4'] ?? null) ? $autoloadDev['psr-4'] : [],
        );

        $normalized = [];
        foreach ($psr4 as $prefix => $dir) {
            if (! is_string($prefix) || ! is_string($dir) || $prefix === '' || $dir === '') {
                continue;
            }
            $p = str_ends_with($prefix, '\\') ? $prefix : $prefix . '\\';
            $normalized[$p] = trim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $dir), DIRECTORY_SEPARATOR);
        }

        uksort($normalized, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return new self($basePath, $normalized);
    }

    public function resolveFileForClass(string $fqcn): ?string
    {
        $class = trim($fqcn);
        if ($class === '') {
            return null;
        }

        $class = ltrim($class, '\\');

        foreach ($this->prefixToRelativeDir as $prefix => $relativeDir) {
            if (! str_starts_with($class, $prefix)) {
                continue;
            }

            $tail = substr($class, strlen($prefix));
            $relativePath = str_replace('\\', DIRECTORY_SEPARATOR, $tail) . '.php';
            $full = $this->basePath . DIRECTORY_SEPARATOR . $relativeDir . DIRECTORY_SEPARATOR . $relativePath;
            $real = realpath($full);

            return $real !== false && is_readable($real) ? $real : null;
        }

        return null;
    }

    public function getBasePath(): string
    {
        return $this->basePath;
    }
}
