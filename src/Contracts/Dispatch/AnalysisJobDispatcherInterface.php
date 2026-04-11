<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Contracts\Dispatch;

use Hamidullo\AILogAnalyzer\Config\PackageConfig;
use Hamidullo\AILogAnalyzer\Domain\LogAnalysisPayload;

interface AnalysisJobDispatcherInterface
{
    public function dispatch(LogAnalysisPayload $payload, PackageConfig $config): void;
}
