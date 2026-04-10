<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer;

final class AIManager
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function config(): array
    {
        return $this->config;
    }
}
