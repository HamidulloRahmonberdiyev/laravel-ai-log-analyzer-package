<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Contracts\Context;

interface ContextSanitizerInterface
{
    /**
     * @param array<string, mixed> $context
     * @param list<string> $redactKeys
     * @return array<string, mixed>
     */
    public function sanitize(array $context, array $redactKeys): array;
}
