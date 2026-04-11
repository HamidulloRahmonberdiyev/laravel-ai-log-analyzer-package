<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Drivers;

use Hamidullo\AILogAnalyzer\Contracts\AIProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class OllamaDriver implements AIProvider
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config,
    ) {
    }

    public function analyze(string $error, array $context = []): string
    {
        $baseUrl = rtrim((string) ($this->config['url'] ?? 'http://127.0.0.1:11434'), '/');
        $model = (string) ($this->config['model'] ?? 'phi3');
        $timeout = (int) ($this->config['timeout'] ?? 60);
        $maxChars = (int) ($this->config['max_prompt_chars'] ?? 12000);

        $prompt = $this->buildPrompt($error, $context);
        $prompt = $this->truncate($prompt, $maxChars);

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout($timeout)
                ->connectTimeout(min(10, $timeout))
                ->post($baseUrl . '/api/generate', [
                    'model' => $model,
                    'prompt' => $prompt,
                    'stream' => false,
                ]);
        } catch (Throwable $e) {
            throw new RuntimeException('Ollama request failed: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Ollama HTTP error: ' . $response->status() . ' ' . $response->body());
        }

        $json = $response->json();
        $text = is_array($json) && isset($json['response']) ? (string) $json['response'] : '';

        if ($text === '') {
            throw new RuntimeException('Ollama returned an empty analysis.');
        }

        return trim($text);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function buildPrompt(string $error, array $context): string
    {
        $encoded = $this->safeJsonEncode($context);

        return <<<PROMPT
You are a senior PHP/Laravel engineer. Analyze this log entry briefly: likely cause, severity, and concrete next steps. Reply in plain text, under 4000 characters.

Log message:
{$error}

Structured context (JSON):
{$encoded}
PROMPT;
    }

    /**
     * @param array<string, mixed> $context
     */
    private function safeJsonEncode(array $context): string
    {
        try {
            return json_encode($context, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (Throwable) {
            return '{}';
        }
    }

    private function truncate(string $text, int $maxChars): string
    {
        if ($maxChars <= 0 || strlen($text) <= $maxChars) {
            return $text;
        }

        return substr($text, 0, $maxChars) . "\n… [truncated]";
    }
}
