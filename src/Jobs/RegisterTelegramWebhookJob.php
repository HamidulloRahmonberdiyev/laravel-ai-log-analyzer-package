<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Jobs;

use Hamidullo\AILogAnalyzer\Infrastructure\Telegram\TelegramApiClient;
use Hamidullo\AILogAnalyzer\Support\InternalLogger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Calls Telegram setWebhook so incoming messages hit this app's webhook URL.
 */
final class RegisterTelegramWebhookJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function handle(TelegramApiClient $telegram, ConfigRepository $config): void
    {
        $tg = $config->get('ai-log-analyzer.telegram', []);
        if (! is_array($tg)) {
            return;
        }

        $token = isset($tg['bot_token']) ? trim((string) $tg['bot_token']) : '';
        if ($token === '') {
            return;
        }

        $wh = is_array($tg['webhook'] ?? null) ? $tg['webhook'] : [];
        if (! (bool) ($wh['enabled'] ?? true)) {
            return;
        }

        $path = isset($wh['path']) && is_string($wh['path']) && $wh['path'] !== ''
            ? trim($wh['path'], '/')
            : 'ai-log-analyzer/telegram/webhook';

        $base = rtrim((string) $config->get('app.url', ''), '/');
        if ($base === '') {
            InternalLogger::log('Telegram setWebhook skipped: APP_URL is empty.');

            return;
        }

        $url = $base . '/' . $path;

        $form = [
            'url' => $url,
            'allowed_updates' => json_encode(['message']),
        ];

        $secret = isset($wh['secret']) && is_string($wh['secret']) ? trim($wh['secret']) : '';
        if ($secret !== '') {
            $form['secret_token'] = $secret;
        }

        try {
            $response = $telegram->postForm($token, 'setWebhook', $form);

            if (! $response->successful()) {
                InternalLogger::log('Telegram setWebhook failed: ' . $response->status() . ' ' . $response->body());

                return;
            }

            $body = $response->json();
            if (! is_array($body) || ($body['ok'] ?? false) !== true) {
                InternalLogger::log('Telegram setWebhook invalid response: ' . $response->body());

                return;
            }

            Cache::forever('ai-log-analyzer-telegram-webhook-hash', self::desiredHash($config));
        } catch (Throwable $e) {
            InternalLogger::log('Telegram setWebhook exception: ' . $e->getMessage());
            throw $e;
        }
    }

    public static function desiredHash(ConfigRepository $config): string
    {
        $tg = $config->get('ai-log-analyzer.telegram', []);
        $wh = is_array($tg) && is_array($tg['webhook'] ?? null) ? $tg['webhook'] : [];
        $path = isset($wh['path']) && is_string($wh['path']) && $wh['path'] !== ''
            ? trim($wh['path'], '/')
            : 'ai-log-analyzer/telegram/webhook';
        $base = rtrim((string) $config->get('app.url', ''), '/');
        $secret = isset($wh['secret']) && is_string($wh['secret']) ? trim($wh['secret']) : '';

        return hash('sha256', $base . '|' . $path . '|' . $secret);
    }
}
