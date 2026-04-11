<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Application;

use Hamidullo\AILogAnalyzer\Config\PackageConfig;
use Hamidullo\AILogAnalyzer\Contracts\AI\AIProviderFactoryInterface;
use Hamidullo\AILogAnalyzer\Contracts\Context\ContextSanitizerInterface;
use Hamidullo\AILogAnalyzer\Infrastructure\Debugging\DebuggingCodeContextBuilder;
use Hamidullo\AILogAnalyzer\Infrastructure\Debugging\MigrationBasenameLister;
use Hamidullo\AILogAnalyzer\Infrastructure\Debugging\RecentLogTailReader;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use RuntimeException;

final class DebuggingChatService
{
    public function __construct(
        private readonly ConfigRepository $configRepository,
        private readonly AIProviderFactoryInterface $aiProviderFactory,
        private readonly ContextSanitizerInterface $contextSanitizer,
        private readonly RecentLogTailReader $recentLogTailReader,
        private readonly MigrationBasenameLister $migrationBasenameLister,
        private readonly DebuggingCodeContextBuilder $debuggingCodeContextBuilder,
    ) {
    }

    /** @param array<string, mixed> $options */
    public function ask(string $question, array $options = []): string
    {
        $trimmed = trim($question);
        if ($trimmed === '') {
            throw new RuntimeException('Debugging chat question is empty.');
        }

        $config = PackageConfig::fromConfigRepository($this->configRepository);
        $raw = $config->raw;
        $dc = is_array($raw['debugging_chat'] ?? null) ? $raw['debugging_chat'] : [];

        if (! (bool) ($dc['enabled'] ?? true)) {
            throw new RuntimeException('AI debugging chat is disabled (ai-log-analyzer.debugging_chat.enabled).');
        }

        $provider = $this->aiProviderFactory->create($config);
        $pathList = $this->resolveLogPaths($dc, $options);
        $excerpt = '';

        if ((bool) ($dc['include_recent_log'] ?? true)) {
            $maxLog = (int) ($dc['max_log_tail_chars'] ?? 8000);
            $excerpt = $this->recentLogTailReader->readTail($pathList, $maxLog);
        }

        $migrationFiles = [];
        if ((bool) ($dc['include_migrations'] ?? true)) {
            $dir = (string) ($dc['migrations_path'] ?? database_path('migrations'));
            if (isset($options['migrations_path']) && is_string($options['migrations_path']) && $options['migrations_path'] !== '') {
                $dir = $options['migrations_path'];
            }
            $limit = (int) ($dc['max_migration_files'] ?? 40);
            $migrationFiles = $this->migrationBasenameLister->listBasenames($dir, $limit);
        }

        $dcForCode = array_merge($dc, $options);
        $codeSnippets = $this->debuggingCodeContextBuilder->build($excerpt, $trimmed, $dcForCode);

        $context = [
            'recent_log_excerpt' => $excerpt,
            'migration_files' => $migrationFiles,
            'project_code_snippets' => $codeSnippets,
        ];
        $sanitized = $this->contextSanitizer->sanitize($context, $config->redactContextKeys);

        return $provider->debuggingChat($trimmed, $sanitized);
    }

    /**
     * @param array<string, mixed> $dc
     * @param array<string, mixed> $options
     * @return list<string>
     */
    private function resolveLogPaths(array $dc, array $options): array
    {
        if (isset($options['log_paths']) && is_array($options['log_paths'])) {
            return $this->filterPaths($options['log_paths']);
        }

        $paths = $dc['log_paths'] ?? [storage_path('logs/laravel.log')];

        return $this->filterPaths(is_array($paths) ? $paths : [storage_path('logs/laravel.log')]);
    }

    /**
     * @param array<mixed> $paths
     * @return list<string>
     */
    private function filterPaths(array $paths): array
    {
        $out = [];
        foreach ($paths as $p) {
            if (is_string($p) && $p !== '') {
                $out[] = $p;
            }
        }

        return $out;
    }
}
