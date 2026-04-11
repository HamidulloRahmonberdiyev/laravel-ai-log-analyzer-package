<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Contracts\Filtering;

use Hamidullo\AILogAnalyzer\Config\PackageConfig;
use Illuminate\Log\Events\MessageLogged;

/**
 * Interface Segregation: small, composable rule for whether a log event should be analyzed.
 */
interface LogEventFilterInterface
{
    public function allows(MessageLogged $event, PackageConfig $config): bool;
}
