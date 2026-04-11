<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Drivers;

use Hamidullo\AILogAnalyzer\Contracts\AIProvider;
use Hamidullo\AILogAnalyzer\Drivers\Concerns\BuildsAnalysisPrompt;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class CohereDriver implements AIProvider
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

        return $this->complete($this->defaultAnalysisSystemPrompt(), $user, 'analysis');
    }

    public function debuggingChat(string $question, array $context = []): string
    {
        $user = $this->truncate($this->buildDebuggingChatUserMessage($question, $context), $this->maxPromptChars());

        return $this->complete($this->debuggingChatSystemPrompt(), $user, 'debugging reply');
    }

    private function complete(string $system, string $userBody, string $emptyLabel): string
    {
        $apiKey = $this->requireApiKey();
        $baseUrl = rtrim((string) ($this->config['base_url'] ?? 'https://api.cohere.ai/v1'), '/');
        $timeout = (int) ($this->config['timeout'] ?? 60);
        $message = $system . "\n\n" . $userBody;

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->timeout($timeout)
                ->connectTimeout(min(10, $timeout))
                ->post($baseUrl . '/chat', [
                    'model' => (string) ($this->config['model'] ?? 'command-r-plus-08-2024'),
                    'message' => $message,
                ]);
        } catch (Throwable $e) {
            throw new RuntimeException('Cohere request failed: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Cohere HTTP error: ' . $response->status() . ' ' . $response->body());
        }

        $json = $response->json();
        $text = is_array($json) && isset($json['text']) ? (string) $json['text'] : '';
        if (trim($text) === '') {
            throw new RuntimeException('Cohere returned an empty ' . $emptyLabel . '.');
        }

        return trim($text);
    }

    private function requireApiKey(): string
    {
        $key = isset($this->config['api_key']) ? trim((string) $this->config['api_key']) : '';
        if ($key === '') {
            throw new RuntimeException('Cohere API key is not configured.');
        }

        return $key;
    }

    private function maxPromptChars(): int
    {
        return (int) ($this->config['max_prompt_chars'] ?? 12000);
    }
}
