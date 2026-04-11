<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Application;

use Hamidullo\AILogAnalyzer\Config\PackageConfig;
use Hamidullo\AILogAnalyzer\Contracts\Context\ContextExporterInterface;
use Hamidullo\AILogAnalyzer\Contracts\Dispatch\AnalysisJobDispatcherInterface;
use Hamidullo\AILogAnalyzer\Contracts\Filtering\LogEventFilterInterface;
use Hamidullo\AILogAnalyzer\Contracts\RateLimit\AnalysisRateLimiterInterface;
use Hamidullo\AILogAnalyzer\Domain\LogAnalysisFingerprint;
use Hamidullo\AILogAnalyzer\Domain\LogAnalysisPayload;
use Hamidullo\AILogAnalyzer\Support\LogLevelNormalizer;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Log\Events\MessageLogged;

/**
 * Orchestrates eligibility, rate limiting, and dispatch (application layer).
 */
final class LogAnalysisCoordinator
{
    public function __construct(
        private readonly ConfigRepository $configRepository,
        private readonly LogEventFilterInterface $logEventFilter,
        private readonly ContextExporterInterface $contextExporter,
        private readonly AnalysisRateLimiterInterface $rateLimiter,
        private readonly AnalysisJobDispatcherInterface $jobDispatcher,
    ) {
    }

    public function coordinate(MessageLogged $event): void
    {
        $config = $this->resolveConfig();

        if (! $this->logEventFilter->allows($event, $config)) {
            return;
        }

        $context = is_array($event->context) ? $event->context : [];
        $level = LogLevelNormalizer::toLowerName($event->level);
        $message = (string) $event->message;

        $safeContext = $this->contextExporter->export($context);

        if ($config->rateLimitEnabled) {
            $key = 'ai-log-analyzer:' . LogAnalysisFingerprint::hash($level, $message, $safeContext);

            if (! $this->rateLimiter->attempt($key, $config->rateLimitMax, $config->rateLimitTtl)) {
                return;
            }
        }

        $payload = new LogAnalysisPayload($level, $message, $safeContext);

        $this->jobDispatcher->dispatch($payload, $config);
    }

    private function resolveConfig(): PackageConfig
    {
        $raw = $this->configRepository->get('ai-log-analyzer', []);

        return PackageConfig::fromArray(is_array($raw) ? $raw : []);
    }
}
