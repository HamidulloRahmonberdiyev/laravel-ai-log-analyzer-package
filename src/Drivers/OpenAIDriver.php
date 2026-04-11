<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Drivers;

use Hamidullo\AILogAnalyzer\Contracts\AIProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class OpenAIDriver implements AIProvider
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
        $apiKey = isset($this->config['api_key']) ? trim((string) $this->config['api_key']) : '';
        if ($apiKey === '') {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        $model = (string) ($this->config['model'] ?? 'gpt-4o-mini');
        $baseUrl = rtrim((string) ($this->config['base_url'] ?? 'https://api.openai.com/v1'), '/');
        $timeout = (int) ($this->config['timeout'] ?? 45);
        $maxChars = (int) ($this->config['max_prompt_chars'] ?? 12000);

        $userContent = $this->buildUserContent($error, $context);
        $userContent = $this->truncate($userContent, $maxChars);

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->timeout($timeout)
                ->connectTimeout(min(10, $timeout))
                ->post($baseUrl . '/chat/completions', [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are a senior PHP/Laravel engineer. Analyze the log entry briefly: likely cause, severity, and concrete next steps. Reply in plain text, under 4000 characters.',
                        ],
                        [
                            'role' => 'user',
                            'content' => $userContent,
                        ],
                    ],
                ]);
        } catch (Throwable $e) {
            throw new RuntimeException('OpenAI request failed: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI HTTP error: ' . $response->status() . ' ' . $response->body());
        }

        $json = $response->json();
        $text = data_get($json, 'choices.0.message.content');

        if (! is_string($text) || $text === '') {
            throw new RuntimeException('OpenAI returned an empty analysis.');
        }

        return trim($text);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function buildUserContent(string $error, array $context): string
    {
        $encoded = $this->safeJsonEncode($context);

        return "Log message:\n{$error}\n\nStructured context (JSON):\n{$encoded}";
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
