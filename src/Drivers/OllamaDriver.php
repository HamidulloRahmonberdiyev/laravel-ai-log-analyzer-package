<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Drivers;

use Hamidullo\AILogAnalyzer\Contracts\AIProvider;
use Hamidullo\AILogAnalyzer\Drivers\Concerns\BuildsAnalysisPrompt;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class OllamaDriver implements AIProvider
{
    use BuildsAnalysisPrompt;

    /** @param array<string, mixed> $config */
    public function __construct(
        private readonly array $config,
    ) {
    }

    public function analyze(string $error, array $context = []): string
    {
        $prompt = $this->truncate($this->buildSingleUserPrompt($error, $context), $this->maxPromptChars());

        try {
            $response = $this->http()->post($this->baseUrl() . '/api/generate', [
                'model' => $this->model(),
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

    public function debuggingChat(string $question, array $context = []): string
    {
        $user = $this->truncate($this->buildDebuggingChatUserMessage($question, $context), $this->maxPromptChars());

        try {
            $response = $this->http()->post($this->baseUrl() . '/api/chat', [
                'model' => $this->model(),
                'messages' => [
                    ['role' => 'system', 'content' => $this->debuggingChatSystemPrompt()],
                    ['role' => 'user', 'content' => $user],
                ],
                'stream' => false,
            ]);
        } catch (Throwable $e) {
            throw new RuntimeException('Ollama debugging chat failed: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Ollama HTTP error: ' . $response->status() . ' ' . $response->body());
        }

        $json = $response->json();
        $text = '';
        if (is_array($json) && isset($json['message']) && is_array($json['message'])) {
            $text = (string) ($json['message']['content'] ?? '');
        }

        if (trim($text) === '') {
            throw new RuntimeException('Ollama returned an empty debugging reply.');
        }

        return trim($text);
    }

    private function http(): PendingRequest
    {
        $timeout = (int) ($this->config['timeout'] ?? 60);
        $http = Http::acceptJson()
            ->asJson()
            ->timeout($timeout)
            ->connectTimeout(min(10, $timeout));

        $key = isset($this->config['api_key']) ? trim((string) $this->config['api_key']) : '';
        if ($key !== '') {
            $http = $http->withToken($key);
        }

        return $http;
    }

    private function baseUrl(): string
    {
        return rtrim((string) ($this->config['url'] ?? 'http://127.0.0.1:11434'), '/');
    }

    private function model(): string
    {
        return (string) ($this->config['model'] ?? 'llama3.2');
    }

    private function maxPromptChars(): int
    {
        return (int) ($this->config['max_prompt_chars'] ?? 12000);
    }
}
