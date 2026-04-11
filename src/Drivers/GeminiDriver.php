<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Drivers;

use Hamidullo\AILogAnalyzer\Contracts\AIProvider;
use Hamidullo\AILogAnalyzer\Drivers\Concerns\BuildsAnalysisPrompt;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class GeminiDriver implements AIProvider
{
    use BuildsAnalysisPrompt;

    /** @param array<string, mixed> $config */
    public function __construct(
        private readonly array $config,
    ) {
    }

    public function analyze(string $error, array $context = []): string
    {
        $user = $this->truncate($this->buildUserContent($error, $context), $this->maxPromptChars());

        return $this->generate($this->defaultAnalysisSystemPrompt(), $user, 'analysis');
    }

    public function debuggingChat(string $question, array $context = []): string
    {
        $user = $this->truncate($this->buildDebuggingChatUserMessage($question, $context), $this->maxPromptChars());

        return $this->generate($this->debuggingChatSystemPrompt(), $user, 'debugging reply');
    }

    private function generate(string $system, string $userText, string $emptyLabel): string
    {
        $apiKey = $this->requireApiKey();
        $modelId = str_replace('models/', '', ltrim((string) ($this->config['model'] ?? 'gemini-1.5-flash'), '/'));
        $baseUrl = rtrim((string) ($this->config['base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $timeout = (int) ($this->config['timeout'] ?? 60);

        $url = sprintf(
            '%s/models/%s:generateContent?key=%s',
            $baseUrl,
            rawurlencode($modelId),
            rawurlencode($apiKey)
        );

        $body = [
            'systemInstruction' => [
                'parts' => [['text' => $system]],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $userText]],
                ],
            ],
        ];

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout($timeout)
                ->connectTimeout(min(10, $timeout))
                ->post($url, $body);
        } catch (Throwable $e) {
            throw new RuntimeException('Gemini request failed: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Gemini HTTP error: ' . $response->status() . ' ' . $response->body());
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Gemini returned an empty ' . $emptyLabel . '.');
        }

        return trim($text);
    }

    private function requireApiKey(): string
    {
        $key = isset($this->config['api_key']) ? trim((string) $this->config['api_key']) : '';
        if ($key === '') {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        return $key;
    }

    private function maxPromptChars(): int
    {
        return (int) ($this->config['max_prompt_chars'] ?? 12000);
    }
}
