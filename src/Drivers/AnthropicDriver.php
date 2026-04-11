<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Drivers;

use Hamidullo\AILogAnalyzer\Contracts\AIProvider;
use Hamidullo\AILogAnalyzer\Drivers\Concerns\BuildsAnalysisPrompt;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class AnthropicDriver implements AIProvider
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

    private function complete(string $system, string $userContent, string $emptyLabel): string
    {
        $apiKey = $this->requireApiKey();
        $baseUrl = rtrim((string) ($this->config['base_url'] ?? 'https://api.anthropic.com/v1'), '/');
        $timeout = (int) ($this->config['timeout'] ?? 60);
        $maxTokens = max(256, (int) ($this->config['max_tokens'] ?? 4096));

        try {
            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => (string) ($this->config['anthropic_version'] ?? '2023-06-01'),
            ])
                ->acceptJson()
                ->asJson()
                ->timeout($timeout)
                ->connectTimeout(min(10, $timeout))
                ->post($baseUrl . '/messages', [
                    'model' => (string) ($this->config['model'] ?? 'claude-3-5-sonnet-20241022'),
                    'max_tokens' => $maxTokens,
                    'system' => $system,
                    'messages' => [
                        ['role' => 'user', 'content' => $userContent],
                    ],
                ]);
        } catch (Throwable $e) {
            throw new RuntimeException('Anthropic request failed: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Anthropic HTTP error: ' . $response->status() . ' ' . $response->body());
        }

        $text = $this->concatAnthropicTextBlocks($response->json());
        if ($text === '') {
            throw new RuntimeException('Anthropic returned an empty ' . $emptyLabel . '.');
        }

        return $text;
    }

    /** @param mixed $json */
    private function concatAnthropicTextBlocks(mixed $json): string
    {
        $blocks = data_get($json, 'content');
        if (! is_array($blocks)) {
            return '';
        }

        $text = '';
        foreach ($blocks as $block) {
            if (is_array($block) && ($block['type'] ?? '') === 'text' && isset($block['text'])) {
                $text .= (string) $block['text'];
            }
        }

        return trim($text);
    }

    private function requireApiKey(): string
    {
        $key = isset($this->config['api_key']) ? trim((string) $this->config['api_key']) : '';
        if ($key === '') {
            throw new RuntimeException('Anthropic API key is not configured.');
        }

        return $key;
    }

    private function maxPromptChars(): int
    {
        return (int) ($this->config['max_prompt_chars'] ?? 12000);
    }
}
