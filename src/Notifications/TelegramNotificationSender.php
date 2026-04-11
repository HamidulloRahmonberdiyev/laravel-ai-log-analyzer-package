<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Notifications;

use Hamidullo\AILogAnalyzer\Config\PackageConfig;
use Hamidullo\AILogAnalyzer\Contracts\Notification\NotificationSenderInterface;
use Hamidullo\AILogAnalyzer\Support\InternalLogger;
use Illuminate\Support\Facades\Http;
use Throwable;

final class TelegramNotificationSender implements NotificationSenderInterface
{
    public function send(string $body, PackageConfig $config): void
    {
        if (! $config->telegramEnabled) {
            return;
        }

        if ($config->telegramBotToken === '' || $config->telegramChatId === '') {
            return;
        }

        $timeout = $config->telegramTimeout;
        $safeText = $this->truncateForTelegram($body);

        foreach ($this->chunkMessage($safeText) as $chunk) {
            try {
                $response = Http::asForm()
                    ->timeout($timeout)
                    ->connectTimeout(min(10, $timeout))
                    ->post('https://api.telegram.org/bot' . $config->telegramBotToken . '/sendMessage', [
                        'chat_id' => $config->telegramChatId,
                        'text' => $chunk,
                        'disable_web_page_preview' => true,
                    ]);

                if (! $response->successful()) {
                    InternalLogger::log('Telegram HTTP error: ' . $response->status() . ' ' . $response->body());
                }
            } catch (Throwable $e) {
                InternalLogger::log('Telegram request failed: ' . $e->getMessage());
            }
        }
    }

    private function truncateForTelegram(string $text): string
    {
        if (strlen($text) <= 3800) {
            return $text;
        }

        return substr($text, 0, 3800) . "\n… [truncated]";
    }

    /**
     * @return list<string>
     */
    private function chunkMessage(string $text): array
    {
        if (function_exists('mb_strlen') && mb_strlen($text) <= 3800) {
            return [$text];
        }

        if (! function_exists('mb_strlen') && strlen($text) <= 3800) {
            return [$text];
        }

        if (function_exists('mb_str_split')) {
            /** @var list<string> */
            return mb_str_split($text, 3500);
        }

        return str_split($text, 3500);
    }
}
