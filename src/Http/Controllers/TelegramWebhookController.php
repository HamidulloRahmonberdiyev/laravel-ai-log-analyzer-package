<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Http\Controllers;

use Hamidullo\AILogAnalyzer\Jobs\ProcessTelegramBotMessageJob;
use Hamidullo\AILogAnalyzer\Support\PackageQueueDispatch;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, Repository $config): JsonResponse
    {
        if (! (bool) $config->get('ai-log-analyzer.enabled', false)) {
            return response()->json(['ok' => false, 'error' => 'disabled'], 503);
        }

        $tg = $config->get('ai-log-analyzer.telegram', []);
        $wh = is_array($tg) && is_array($tg['webhook'] ?? null) ? $tg['webhook'] : [];

        if (! (bool) ($wh['enabled'] ?? true)) {
            return response()->json(['ok' => false, 'error' => 'webhook_disabled'], 503);
        }

        $secret = isset($wh['secret']) && is_string($wh['secret']) ? trim($wh['secret']) : '';
        if ($secret !== '') {
            $header = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');
            if (! hash_equals($secret, $header)) {
                return response()->json(['ok' => false], 403);
            }
        }

        $botToken = is_array($tg) && isset($tg['bot_token']) ? trim((string) $tg['bot_token']) : '';
        if ($botToken === '') {
            return response()->json(['ok' => false, 'error' => 'no_bot_token'], 503);
        }

        /** @var array<string, mixed> $update */
        $update = $request->all();

        $pending = ProcessTelegramBotMessageJob::dispatch($update);
        PackageQueueDispatch::configure($pending, $config);

        return response()->json(['ok' => true]);
    }
}
