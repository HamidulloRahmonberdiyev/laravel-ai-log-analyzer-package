<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Notifications;

use Hamidullo\AILogAnalyzer\Domain\LogAnalysisPayload;
use Throwable;

final class LogAnalysisNotificationBodyFormatter
{
    /**
     * @param array<string, mixed> $sanitized
     */
    public function format(LogAnalysisPayload $payload, array $sanitized, string $analysis, bool $analysisFailed): string
    {
        $lines = [
            'Laravel AI Log Analyzer',
            'Level: ' . $payload->level,
            'Message: ' . $payload->message,
        ];

        if ($analysisFailed) {
            $lines[] = 'AI analysis: unavailable (see server error_log for details).';
        } elseif ($analysis !== '') {
            $lines[] = 'AI analysis:';
            $lines[] = $analysis;
        }

        $lines[] = 'Context (sanitized JSON):';
        $lines[] = $this->safeJsonEncode($sanitized);

        return implode("\n\n", $lines);
    }

    /**
     * @param array<string, mixed> $sanitized
     */
    private function safeJsonEncode(array $sanitized): string
    {
        try {
            return json_encode($sanitized, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (Throwable) {
            return '{}';
        }
    }
}
