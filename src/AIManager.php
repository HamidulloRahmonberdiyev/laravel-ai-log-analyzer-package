<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer;

use Hamidullo\AILogAnalyzer\Application\LogAnalysisCoordinator;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Log\Events\MessageLogged;

/**
 * Facade-style entry point (Dependency Inversion: consumers may depend on this stable name).
 */
final class AIManager
{
    public function __construct(
        private readonly LogAnalysisCoordinator $coordinator,
        private readonly ConfigRepository $configRepository,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function config(): array
    {
        $cfg = $this->configRepository->get('ai-log-analyzer', []);

        return is_array($cfg) ? $cfg : [];
    }

    public function handleMessageLogged(MessageLogged $event): void
    {
        $this->coordinator->coordinate($event);
    }
}
