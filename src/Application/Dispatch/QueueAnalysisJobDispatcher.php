<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Application\Dispatch;

use Hamidullo\AILogAnalyzer\Config\PackageConfig;
use Hamidullo\AILogAnalyzer\Contracts\Dispatch\AnalysisJobDispatcherInterface;
use Hamidullo\AILogAnalyzer\Domain\LogAnalysisPayload;
use Hamidullo\AILogAnalyzer\Jobs\AnalyzeLogEntryJob;
use Illuminate\Contracts\Config\Repository as ConfigRepository;

final class QueueAnalysisJobDispatcher implements AnalysisJobDispatcherInterface
{
    public function __construct(
        private readonly ConfigRepository $configRepository,
    ) {
    }

    public function dispatch(LogAnalysisPayload $payload, PackageConfig $config): void
    {
        $pending = AnalyzeLogEntryJob::dispatch($payload);

        if ($this->shouldDispatchAfterResponse($config)) {
            $pending->afterResponse();

            return;
        }

        $connection = $config->queueConnection;
        $queueName = $config->queueName;

        if (is_string($connection) && $connection !== '') {
            $pending->onConnection($connection);
        }

        if (is_string($queueName) && $queueName !== '') {
            $pending->onQueue($queueName);
        }
    }

    private function shouldDispatchAfterResponse(PackageConfig $config): bool
    {
        if (! $config->queueEnabled) {
            return true;
        }

        $configured = $config->queueConnection;
        $connectionName = is_string($configured) && $configured !== ''
            ? $configured
            : (string) $this->configRepository->get('queue.default', 'sync');

        $driver = (string) $this->configRepository->get('queue.connections.' . $connectionName . '.driver', 'sync');

        return $driver === 'sync';
    }
}
