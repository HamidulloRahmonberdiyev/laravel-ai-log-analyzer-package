<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Contracts\RateLimit;

interface AnalysisRateLimiterInterface
{
    /**
     * @return bool True if the attempt is allowed (and recorded), false if rate-limited.
     */
    public function attempt(string $key, int $maxAttempts, int $decaySeconds): bool;
}
