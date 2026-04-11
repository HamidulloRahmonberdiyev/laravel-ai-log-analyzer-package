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
    private const TELEGRAM_MAX_MESSAGE_CHARS = 4096;

    public function send(string $body, PackageConfig $config): void
    {
        if (! $config->telegramEnabled) {
            return;
        }

        if ($config->telegramBotToken === '' || $config->telegramChatId === '') {
            return;
        }

        $timeout = $config->telegramTimeout;
        $isHtml = $this->looksLikeTelegramHtml($body);
        $safeText = $isHtml ? $this->capTelegramHtml($body) : $this->truncatePlain($body);

        foreach ($this->chunkMessage($safeText, $isHtml) as $index => $chunk) {
            try {
                $payload = [
                    'chat_id' => $config->telegramChatId,
                    'text' => $chunk,
                    'disable_web_page_preview' => true,
                ];
                if ($isHtml && $index === 0) {
                    $payload['parse_mode'] = 'HTML';
                }

                $response = Http::asForm()
                    ->timeout($timeout)
                    ->connectTimeout(min(10, $timeout))
                    ->post('https://api.telegram.org/bot' . $config->telegramBotToken . '/sendMessage', $payload);

                if (! $response->successful()) {
                    InternalLogger::log('Telegram HTTP error: ' . $response->status() . ' ' . $response->body());
                }
            } catch (Throwable $e) {
                InternalLogger::log('Telegram request failed: ' . $e->getMessage());
            }
        }
    }

    private function looksLikeTelegramHtml(string $text): bool
    {
        return str_contains($text, '<b>') || str_contains($text, '<pre>');
    }

    private function capTelegramHtml(string $text): string
    {
        if (strlen($text) <= self::TELEGRAM_MAX_MESSAGE_CHARS) {
            return $text;
        }

        return substr($text, 0, self::TELEGRAM_MAX_MESSAGE_CHARS - 40) . "\n\n<i>… truncated</i>";
    }

    private function truncatePlain(string $text): string
    {
        if (strlen($text) <= 3800) {
            return $text;
        }

        return substr($text, 0, 3800) . "\n\n… [truncated]";
    }

    /**
     * @return list<string>
     */
    private function chunkMessage(string $text, bool $isHtml): array
    {
        if ($isHtml) {
            return [$text];
        }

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
