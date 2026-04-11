<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Console;

use Hamidullo\AILogAnalyzer\Application\DebuggingChatService;
use Hamidullo\AILogAnalyzer\Support\DebuggingChatConsolePresenter;
use Illuminate\Console\Command;
use Throwable;

final class AiDebuggingChatCommand extends Command
{
    protected $signature = 'ai-log-analyzer:debug-chat
                            {question* : Why is something failing?}';

    protected $description = 'AI debugging chat (log tail + migrations from config).';

    public function handle(DebuggingChatService $debuggingChatService): int
    {
        $parts = $this->argument('question');
        $q = is_array($parts) ? trim(implode(' ', $parts)) : trim((string) $parts);

        try {
            $answer = $debuggingChatService->ask($q);
            $this->line(DebuggingChatConsolePresenter::format($answer));
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
