<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Infrastructure\Telegram;

use Hamidullo\AILogAnalyzer\Support\InternalLogger;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Low-level Telegram Bot API sendMessage (used by notifications and bot replies).
 */
final class TelegramApiClient
{
    public function sendMessage(
        string $botToken,
        string $chatId,
        string $text,
        int $timeout,
        ?string $parseMode = null,
        bool $withShareButton = true,
    ): void {
        if ($botToken === '' || $chatId === '') {
            return;
        }

        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'disable_web_page_preview' => true,
        ];

        if ($parseMode !== null && $parseMode !== '') {
            $payload['parse_mode'] = $parseMode;
        }

        if ($withShareButton) {
            $payload['reply_markup'] = TelegramShareMarkup::replyMarkupJson($text);
        }

        try {
            $response = Http::asForm()
                ->timeout($timeout)
                ->connectTimeout(min(10, $timeout))
                ->post('https://api.telegram.org/bot' . $botToken . '/sendMessage', $payload);

            if (! $response->successful()) {
                InternalLogger::log('Telegram sendMessage HTTP error: ' . $response->status() . ' ' . $response->body());
            }
        } catch (Throwable $e) {
            InternalLogger::log('Telegram sendMessage failed: ' . $e->getMessage());
        }
    }

    /**
     * @param array<string, mixed> $query
     */
    public function get(string $botToken, string $method, array $query = []): \Illuminate\Http\Client\Response
    {
        return Http::timeout(30)
            ->get('https://api.telegram.org/bot' . $botToken . '/' . $method, $query);
    }

    /**
     * @param array<string, mixed> $form
     */
    public function postForm(string $botToken, string $method, array $form): \Illuminate\Http\Client\Response
    {
        return Http::asForm()
            ->timeout(60)
            ->post('https://api.telegram.org/bot' . $botToken . '/' . $method, $form);
    }
}
