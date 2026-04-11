<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Infrastructure\RateLimiting;

use Hamidullo\AILogAnalyzer\Contracts\RateLimit\AnalysisRateLimiterInterface;
use Illuminate\Support\Facades\RateLimiter;

final class LaravelAnalysisRateLimiter implements AnalysisRateLimiterInterface
{
    public function attempt(string $key, int $maxAttempts, int $decaySeconds): bool
    {
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return false;
        }

        RateLimiter::hit($key, $decaySeconds);

        return true;
    }
}
