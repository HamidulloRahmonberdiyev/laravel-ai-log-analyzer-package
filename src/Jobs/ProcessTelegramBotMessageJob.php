<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Jobs;

use Hamidullo\AILogAnalyzer\Application\DebuggingChatService;
use Hamidullo\AILogAnalyzer\Config\PackageConfig;
use Hamidullo\AILogAnalyzer\Infrastructure\Telegram\TelegramApiClient;
use Hamidullo\AILogAnalyzer\Support\InternalLogger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use RuntimeException;
use Throwable;

/**
 * Handles Telegram Bot API updates: user text → debugging chat AI reply.
 *
 * @phpstan-type TelegramUpdate array<string, mixed>
 */
final class ProcessTelegramBotMessageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 2;

    public int $timeout = 180;

    /**
     * @param TelegramUpdate $update
     */
    public function __construct(
        public readonly array $update,
    ) {
    }

    public function handle(
        ConfigRepository $configRepository,
        DebuggingChatService $debuggingChat,
        TelegramApiClient $telegram,
    ): void {
        $config = PackageConfig::fromConfigRepository($configRepository);
        $raw = $config->raw;
        $tg = is_array($raw['telegram'] ?? null) ? $raw['telegram'] : [];

        if (trim((string) ($tg['bot_token'] ?? '')) === '') {
            return;
        }

        $text = $this->extractMessageText($this->update);
        $chatId = $this->extractChatId($this->update);

        if ($chatId === null) {
            return;
        }

        $chatIdStr = (string) $chatId;
        $botToken = $config->telegramBotToken;
        $timeout = $config->telegramTimeout;
        $share = (bool) ($tg['share_button_enabled'] ?? true);

        if ($text === null || trim($text) === '') {
            return;
        }

        $trimmed = trim($text);

        if (str_starts_with($trimmed, '/')) {
            if (str_starts_with($trimmed, '/start') || $trimmed === '/start') {
                $welcome = 'Salom! Loyihangiz haqida savol yozing — AI kontekst (log, migratsiyalar) bilan javob beradi.';
                foreach ($this->chunkPlain($welcome) as $part) {
                    $telegram->sendMessage($botToken, $chatIdStr, $part, $timeout, null, $share);
                }

                return;
            }

            foreach ($this->chunkPlain('Buyruqlar: /start — yordam.') as $part) {
                $telegram->sendMessage($botToken, $chatIdStr, $part, $timeout, null, $share);
            }

            return;
        }

        try {
            $answer = $debuggingChat->ask($trimmed);
        } catch (RuntimeException $e) {
            foreach ($this->chunkPlain('Xatolik: ' . $e->getMessage()) as $part) {
                $telegram->sendMessage($botToken, $chatIdStr, $part, $timeout, null, $share);
            }

            return;
        } catch (Throwable $e) {
            InternalLogger::log('Telegram bot AI ask failed: ' . $e->getMessage());
            foreach ($this->chunkPlain('AI javob olishda xatolik yuz berdi.') as $part) {
                $telegram->sendMessage($botToken, $chatIdStr, $part, $timeout, null, $share);
            }

            return;
        }

        foreach ($this->chunkPlain($answer) as $part) {
            $telegram->sendMessage($botToken, $chatIdStr, $part, $timeout, null, $share);
        }
    }

    /**
     * @param TelegramUpdate $update
     */
    private function extractMessageText(array $update): ?string
    {
        $msg = $update['message'] ?? null;
        if (! is_array($msg)) {
            return null;
        }

        $t = $msg['text'] ?? null;

        return is_string($t) ? $t : null;
    }

    /**
     * @param TelegramUpdate $update
     */
    private function extractChatId(array $update): int|string|null
    {
        $msg = $update['message'] ?? null;
        if (! is_array($msg)) {
            return null;
        }

        $chat = $msg['chat'] ?? null;
        if (! is_array($chat)) {
            return null;
        }

        $id = $chat['id'] ?? null;

        if (is_int($id) || is_string($id)) {
            return $id;
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function chunkPlain(string $text): array
    {
        $max = 3500;
        if (function_exists('mb_strlen') && mb_strlen($text) <= $max) {
            return [$text];
        }

        if (! function_exists('mb_strlen') && strlen($text) <= $max) {
            return [$text];
        }

        if (function_exists('mb_str_split')) {
            /** @var list<string> */
            return mb_str_split($text, $max);
        }

        return str_split($text, $max);
    }
}
