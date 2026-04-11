<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Notifications;

use Hamidullo\AILogAnalyzer\Domain\LogAnalysisPayload;
use Hamidullo\AILogAnalyzer\Support\TelegramHtmlEscaper;
use Throwable;

final class LogAnalysisNotificationBodyFormatter
{
    private const MAX_MESSAGE_CHARS = 700;
    private const MAX_ANALYSIS_CHARS = 1200;
    private const MAX_JSON_CHARS = 800;

    /** @param array<string, mixed> $sanitized */
    public function format(LogAnalysisPayload $payload, array $sanitized, string $analysis, bool $analysisFailed): string
    {
        $msg = $this->clip($payload->message, self::MAX_MESSAGE_CHARS);
        $analysisText = $this->clip($analysis, self::MAX_ANALYSIS_CHARS);

        $parts = [
            '<b>🤖 Laravel AI Log Analyzer</b>',
            '',
            '<b>📌 Level</b>',
            '<code>' . TelegramHtmlEscaper::text($payload->level) . '</code>',
            '',
            '<b>💬 Message</b>',
            '<pre>' . TelegramHtmlEscaper::text($msg) . '</pre>',
            '',
        ];

        $parts[] = '<b>🧠 AI analysis</b>';
        if ($analysisFailed) {
            $parts[] = '<i>' . TelegramHtmlEscaper::text('Unavailable — check server error_log or queue failed jobs.') . '</i>';
        } elseif ($analysisText !== '') {
            $parts[] = '<pre>' . TelegramHtmlEscaper::text($analysisText) . '</pre>';
        } else {
            $parts[] = '<i>' . TelegramHtmlEscaper::text('(empty)') . '</i>';
        }

        $json = $this->clip($this->prettyJson($sanitized), self::MAX_JSON_CHARS);
        $parts[] = '';
        $parts[] = '<b>📎 Context (sanitized)</b>';
        $parts[] = '<pre>' . TelegramHtmlEscaper::text($json) . '</pre>';

        return implode("\n", $parts);
    }

    private function clip(string $value, int $max): string
    {
        if (strlen($value) <= $max) {
            return $value;
        }

        return substr($value, 0, max(0, $max - 3)) . '...';
    }

    /** @param array<string, mixed> $sanitized */
    private function prettyJson(array $sanitized): string
    {
        try {
            return json_encode($sanitized, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (Throwable) {
            return '{}';
        }
    }
}
