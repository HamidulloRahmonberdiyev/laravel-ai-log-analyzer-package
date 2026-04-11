<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Contracts;

interface AIProvider
{
    /**
     * @param array<string, mixed> $context
     */
    public function analyze(string $error, array $context = []): string;

    /**
     * @param array<string, mixed> $context
     */
    public function debuggingChat(string $question, array $context = []): string;
}
