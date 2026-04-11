<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Config;

use Illuminate\Contracts\Config\Repository;

final readonly class PackageConfig
{
    /**
     * @param list<string> $logLevels
     * @param list<string> $ignoreMessagePatterns
     * @param list<string> $redactContextKeys
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public bool $enabled,
        public array $logLevels,
        public array $ignoreMessagePatterns,
        public bool $rateLimitEnabled,
        public int $rateLimitTtl,
        public int $rateLimitMax,
        public bool $queueEnabled,
        public ?string $queueConnection,
        public ?string $queueName,
        public array $redactContextKeys,
        public bool $telegramEnabled,
        public string $telegramBotToken,
        public string $telegramChatId,
        public int $telegramTimeout,
        public array $raw,
    ) {
    }

    public static function fromConfigRepository(Repository $config): self
    {
        $raw = $config->get('ai-log-analyzer', []);

        return self::fromArray(is_array($raw) ? $raw : []);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $logLevels = $data['log_levels'] ?? ['error', 'critical', 'alert', 'emergency'];
        $normalizedLevels = [];
        if (is_array($logLevels)) {
            foreach ($logLevels as $lvl) {
                $normalizedLevels[] = strtolower((string) $lvl);
            }
        }
        $normalizedLevels = array_values(array_unique($normalizedLevels));

        $patterns = $data['ignore_message_patterns'] ?? [];
        $patternList = [];
        if (is_array($patterns)) {
            foreach ($patterns as $p) {
                if (is_string($p) && $p !== '') {
                    $patternList[] = $p;
                }
            }
        }

        $rl = $data['rate_limit'] ?? [];
        $queue = $data['queue'] ?? [];
        $tg = $data['telegram'] ?? [];
        $redact = $data['redact_context_keys'] ?? [];

        return new self(
            enabled: (bool) ($data['enabled'] ?? false),
            logLevels: $normalizedLevels !== [] ? $normalizedLevels : ['error', 'critical', 'alert', 'emergency'],
            ignoreMessagePatterns: $patternList,
            rateLimitEnabled: is_array($rl) ? (bool) ($rl['enabled'] ?? true) : true,
            rateLimitTtl: max(1, is_array($rl) ? (int) ($rl['cache_ttl'] ?? 600) : 600),
            rateLimitMax: max(1, is_array($rl) ? (int) ($rl['max_per_window'] ?? 1) : 1),
            queueEnabled: is_array($queue) ? (bool) ($queue['enabled'] ?? true) : true,
            queueConnection: is_array($queue) && isset($queue['connection']) && is_string($queue['connection']) && $queue['connection'] !== ''
                ? $queue['connection']
                : null,
            queueName: is_array($queue) && isset($queue['name']) && is_string($queue['name']) && $queue['name'] !== ''
                ? $queue['name']
                : null,
            redactContextKeys: is_array($redact)
                ? array_values(array_filter(array_map(static fn (mixed $k): string => (string) $k, $redact)))
                : [],
            telegramEnabled: is_array($tg) ? (bool) ($tg['enabled'] ?? true) : true,
            telegramBotToken: is_array($tg) && isset($tg['bot_token']) ? trim((string) $tg['bot_token']) : '',
            telegramChatId: is_array($tg) && isset($tg['chat_id']) ? trim((string) $tg['chat_id']) : '',
            telegramTimeout: max(1, is_array($tg) ? (int) ($tg['timeout'] ?? 15) : 15),
            raw: $data,
        );
    }

    public function hasTelegramDeliveryConfigured(): bool
    {
        return $this->telegramEnabled && $this->telegramBotToken !== '' && $this->telegramChatId !== '';
    }
}
