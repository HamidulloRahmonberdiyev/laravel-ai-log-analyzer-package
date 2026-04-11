<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Domain;

/**
 * Value object passed to the queue and analysis handler.
 *
 * @phpstan-type Context array<string, mixed>
 */
final readonly class LogAnalysisPayload
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $level,
        public string $message,
        public array $context,
    ) {
    }
}
