<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Contracts\Context;

interface ContextExporterInterface
{
    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function export(array $context): array;
}
