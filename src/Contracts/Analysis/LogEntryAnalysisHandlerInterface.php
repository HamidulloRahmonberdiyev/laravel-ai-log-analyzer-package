<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Contracts\Analysis;

use Hamidullo\AILogAnalyzer\Domain\LogAnalysisPayload;

interface LogEntryAnalysisHandlerInterface
{
    public function handle(LogAnalysisPayload $payload): void;
}
