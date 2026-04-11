<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Jobs;

use Hamidullo\AILogAnalyzer\Contracts\Analysis\LogEntryAnalysisHandlerInterface;
use Hamidullo\AILogAnalyzer\Domain\LogAnalysisPayload;
use Hamidullo\AILogAnalyzer\Support\InternalLogger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

final class AnalyzeLogEntryJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(
        public readonly LogAnalysisPayload $payload,
    ) {
    }

    public function handle(LogEntryAnalysisHandlerInterface $handler): void
    {
        $handler->handle($this->payload);
    }

    public function failed(?Throwable $exception = null): void
    {
        $msg = $exception !== null ? $exception->getMessage() : 'unknown error';
        InternalLogger::log('Queued job failed permanently: ' . $msg);
    }
}
