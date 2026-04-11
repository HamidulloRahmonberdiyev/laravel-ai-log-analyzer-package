<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Domain;

final class LogAnalysisFingerprint
{
    /**
     * @param array<string, mixed> $safeContext
     */
    public static function hash(string $level, string $message, array $safeContext): string
    {
        $encoded = self::stableContextJson($safeContext);

        return hash('sha256', $level . "\n" . $message . "\n" . $encoded);
    }

    /**
     * @param array<string, mixed> $safeContext
     */
    private static function stableContextJson(array $safeContext): string
    {
        try {
            return json_encode($safeContext, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable) {
            return 'unserializable';
        }
    }
}
