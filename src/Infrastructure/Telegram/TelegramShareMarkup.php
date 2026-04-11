<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Infrastructure\Telegram;

use JsonException;
use RuntimeException;

/**
 * Inline keyboard: "Ulashish" opens Telegram native share with message excerpt.
 */
final class TelegramShareMarkup
{
    private const MAX_URL_LENGTH = 2048;

    private const MAX_SHARE_TEXT = 700;

    public static function replyMarkupJson(string $messagePlainText): string
    {
        $plain = trim(strip_tags($messagePlainText));
        if (function_exists('mb_substr')) {
            $plain = mb_substr($plain, 0, self::MAX_SHARE_TEXT);
        } else {
            $plain = substr($plain, 0, self::MAX_SHARE_TEXT);
        }

        $url = 'https://t.me/share/url?text=' . rawurlencode($plain !== '' ? $plain : ' ');

        if (strlen($url) > self::MAX_URL_LENGTH) {
            $url = 'https://t.me/share/url?text=' . rawurlencode(substr($plain, 0, 200));
        }

        try {
            return json_encode([
                'inline_keyboard' => [
                    [
                        [
                            'text' => 'Ulashish',
                            'url' => $url,
                        ],
                    ],
                ],
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        } catch (JsonException $e) {
            throw new RuntimeException('Telegram reply_markup JSON failed: ' . $e->getMessage(), 0, $e);
        }
    }
}
