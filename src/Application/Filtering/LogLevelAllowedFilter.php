<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Application\Filtering;

use Hamidullo\AILogAnalyzer\Config\PackageConfig;
use Hamidullo\AILogAnalyzer\Contracts\Filtering\LogEventFilterInterface;
use Hamidullo\AILogAnalyzer\Support\LogLevelNormalizer;
use Illuminate\Log\Events\MessageLogged;

final class LogLevelAllowedFilter implements LogEventFilterInterface
{
    public function allows(MessageLogged $event, PackageConfig $config): bool
    {
        $level = LogLevelNormalizer::toLowerName($event->level);
        $allowed = $config->logLevels;

        return $allowed === [] || in_array($level, $allowed, true);
    }
}
