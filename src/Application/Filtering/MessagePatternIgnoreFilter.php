<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Application\Filtering;

use Hamidullo\AILogAnalyzer\Config\PackageConfig;
use Hamidullo\AILogAnalyzer\Contracts\Filtering\LogEventFilterInterface;
use Illuminate\Log\Events\MessageLogged;

final class MessagePatternIgnoreFilter implements LogEventFilterInterface
{
    public function allows(MessageLogged $event, PackageConfig $config): bool
    {
        $message = (string) $event->message;

        foreach ($config->ignoreMessagePatterns as $pattern) {
            $result = @preg_match($pattern, $message);
            if ($result === 1) {
                return false;
            }
        }

        return true;
    }
}
