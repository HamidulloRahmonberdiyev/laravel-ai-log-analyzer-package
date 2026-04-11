<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer;

use Hamidullo\AILogAnalyzer\Application\DebuggingChatService;
use Hamidullo\AILogAnalyzer\Application\LogAnalysisCoordinator;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Log\Events\MessageLogged;

final class AIManager
{
    public function __construct(
        private readonly LogAnalysisCoordinator $coordinator,
        private readonly ConfigRepository $configRepository,
        private readonly DebuggingChatService $debuggingChatService,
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

    /**
     * @param array<string, mixed> $options
     */
    public function debuggingChat(string $question, array $options = []): string
    {
        return $this->debuggingChatService->ask($question, $options);
    }
}
