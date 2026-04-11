<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Contracts\RateLimit;

interface AnalysisRateLimiterInterface
{
    public function attempt(string $key, int $maxAttempts, int $decaySeconds): bool;
}
