<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Support;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Bus\PendingDispatch;

/**
 * Applies ai-log-analyzer.queue.* to a pending job dispatch (same rules as log analysis jobs).
 */
final class PackageQueueDispatch
{
    public static function configure(PendingDispatch $pending, Repository $config): void
    {
        if (! (bool) $config->get('ai-log-analyzer.queue.enabled', true)) {
            $pending->afterResponse();

            return;
        }

        $connection = $config->get('ai-log-analyzer.queue.connection');
        $name = $config->get('ai-log-analyzer.queue.name');

        if (is_string($connection) && $connection !== '') {
            $pending->onConnection($connection);
        }

        if (is_string($name) && $name !== '') {
            $pending->onQueue($name);
        }
    }
}
