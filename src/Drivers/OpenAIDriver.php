<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Drivers;

use Hamidullo\AILogAnalyzer\Contracts\AIProvider;
use Hamidullo\AILogAnalyzer\Drivers\Concerns\BuildsAnalysisPrompt;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class OpenAIDriver implements AIProvider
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

        return $this->chatCompletion([
            ['role' => 'system', 'content' => $this->defaultAnalysisSystemPrompt()],
            ['role' => 'user', 'content' => $user],
        ], 'analysis');
    }

    public function debuggingChat(string $question, array $context = []): string
    {
        $user = $this->truncate($this->buildDebuggingChatUserMessage($question, $context), $this->maxPromptChars());

        return $this->chatCompletion([
            ['role' => 'system', 'content' => $this->debuggingChatSystemPrompt()],
            ['role' => 'user', 'content' => $user],
        ], 'debugging reply');
    }

    /** @param list<array{role: string, content: string}> $messages */
    private function chatCompletion(array $messages, string $emptyLabel): string
    {
        $apiKey = $this->requireApiKey();

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->timeout($this->timeoutSeconds())
                ->connectTimeout(min(10, $this->timeoutSeconds()))
                ->post($this->baseUrl() . '/chat/completions', [
                    'model' => $this->model(),
                    'messages' => $messages,
                ]);
        } catch (Throwable $e) {
            throw new RuntimeException('OpenAI-compatible request failed: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI-compatible HTTP error: ' . $response->status() . ' ' . $response->body());
        }

        $text = data_get($response->json(), 'choices.0.message.content');
        if (! is_string($text) || $text === '') {
            throw new RuntimeException('OpenAI-compatible provider returned an empty ' . $emptyLabel . '.');
        }

        return trim($text);
    }

    private function requireApiKey(): string
    {
        $key = isset($this->config['api_key']) ? trim((string) $this->config['api_key']) : '';
        if ($key === '') {
            throw new RuntimeException('OpenAI-compatible API key is not configured.');
        }

        return $key;
    }

    private function model(): string
    {
        return (string) ($this->config['model'] ?? 'gpt-4o-mini');
    }

    private function baseUrl(): string
    {
        return rtrim((string) ($this->config['base_url'] ?? 'https://api.openai.com/v1'), '/');
    }

    private function timeoutSeconds(): int
    {
        return (int) ($this->config['timeout'] ?? 45);
    }

    private function maxPromptChars(): int
    {
        return (int) ($this->config['max_prompt_chars'] ?? 12000);
    }
}
