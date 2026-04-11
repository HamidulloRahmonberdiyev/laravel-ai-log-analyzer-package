<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Application\Filtering;

use Hamidullo\AILogAnalyzer\Config\PackageConfig;
use Hamidullo\AILogAnalyzer\Contracts\Filtering\LogEventFilterInterface;
use Illuminate\Log\Events\MessageLogged;

/**
 * Composes multiple filters (Single Responsibility per filter; Open/Closed via composition).
 */
final class CompositeLogEventFilter implements LogEventFilterInterface
{
    /**
     * @param list<LogEventFilterInterface> $filters
     */
    public function __construct(
        private readonly array $filters,
    ) {
    }

    public function allows(MessageLogged $event, PackageConfig $config): bool
    {
        foreach ($this->filters as $filter) {
            if (! $filter->allows($event, $config)) {
                return false;
            }
        }

        return true;
    }
}
