<?php

declare(strict_types=1);

use Hamidullo\AILogAnalyzer\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

$path = trim((string) config('ai-log-analyzer.telegram.webhook.path', 'ai-log-analyzer/telegram/webhook'), '/');

Route::middleware(['api'])->post($path, TelegramWebhookController::class)
    ->name('ai-log-analyzer.telegram.webhook');
