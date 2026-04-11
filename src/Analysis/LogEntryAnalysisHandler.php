<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Analysis;

use Hamidullo\AILogAnalyzer\Config\PackageConfig;
use Hamidullo\AILogAnalyzer\Contracts\AI\AIProviderFactoryInterface;
use Hamidullo\AILogAnalyzer\Contracts\Analysis\LogEntryAnalysisHandlerInterface;
use Hamidullo\AILogAnalyzer\Contracts\Context\ContextSanitizerInterface;
use Hamidullo\AILogAnalyzer\Contracts\Notification\NotificationSenderInterface;
use Hamidullo\AILogAnalyzer\Domain\LogAnalysisPayload;
use Hamidullo\AILogAnalyzer\Notifications\LogAnalysisNotificationBodyFormatter;
use Hamidullo\AILogAnalyzer\Support\InternalLogger;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Throwable;

/**
 * Single-responsibility pipeline executed inside the queue worker.
 */
final class LogEntryAnalysisHandler implements LogEntryAnalysisHandlerInterface
{
    public function __construct(
        private readonly ConfigRepository $configRepository,
        private readonly AIProviderFactoryInterface $aiProviderFactory,
        private readonly ContextSanitizerInterface $contextSanitizer,
        private readonly LogAnalysisNotificationBodyFormatter $bodyFormatter,
        private readonly NotificationSenderInterface $notificationSender,
    ) {
    }

    public function handle(LogAnalysisPayload $payload): void
    {
        $config = $this->resolveConfig();

        if (! $config->enabled) {
            return;
        }

        $sanitized = $this->contextSanitizer->sanitize($payload->context, $config->redactContextKeys);

        $analysis = '';
        $analysisFailed = false;

        try {
            $provider = $this->aiProviderFactory->create($config);
            $analysis = $provider->analyze($payload->message, $sanitized);
        } catch (Throwable $e) {
            $analysisFailed = true;
            InternalLogger::log('AI analysis failed: ' . $e->getMessage());
        }

        $body = $this->bodyFormatter->format($payload, $sanitized, $analysis, $analysisFailed);

        $this->notificationSender->send($body, $config);
    }

    private function resolveConfig(): PackageConfig
    {
        $raw = $this->configRepository->get('ai-log-analyzer', []);

        return PackageConfig::fromArray(is_array($raw) ? $raw : []);
    }
}
