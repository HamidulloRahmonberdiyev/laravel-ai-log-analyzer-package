<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Application\Filtering;

use Hamidullo\AILogAnalyzer\Config\PackageConfig;
use Hamidullo\AILogAnalyzer\Contracts\Filtering\LogEventFilterInterface;
use Illuminate\Log\Events\MessageLogged;

final class TelegramNotificationReadyFilter implements LogEventFilterInterface
{
    public function allows(MessageLogged $event, PackageConfig $config): bool
    {
        return $config->hasTelegramDeliveryConfigured();
    }
}
