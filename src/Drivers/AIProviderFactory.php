<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Drivers;

use Hamidullo\AILogAnalyzer\Config\PackageConfig;
use Hamidullo\AILogAnalyzer\Contracts\AI\AIProviderFactoryInterface;
use Hamidullo\AILogAnalyzer\Contracts\AIProvider;
use InvalidArgumentException;

final class AIProviderFactory implements AIProviderFactoryInterface
{
    public function create(PackageConfig $config): AIProvider
    {
        $data = $config->raw;
        $name = strtolower((string) ($data['ai']['provider'] ?? 'ollama'));
        $providers = $data['providers'] ?? [];

        if (! is_array($providers) || ! isset($providers[$name]) || ! is_array($providers[$name])) {
            throw new InvalidArgumentException(sprintf('AI provider configuration for [%s] is missing.', $name));
        }

        $providerConfig = $providers[$name];

        $this->assertOpenAiCompatibleBaseUrl($name, $providerConfig);

        return match ($name) {
            'openai', 'mistral', 'xai', 'jina', 'voyageai', 'elevenlabs' => new OpenAIDriver($providerConfig),
            'anthropic' => new AnthropicDriver($providerConfig),
            'cohere' => new CohereDriver($providerConfig),
            'gemini' => new GeminiDriver($providerConfig),
            'ollama' => new OllamaDriver($providerConfig),
            default => throw new InvalidArgumentException(sprintf(
                'Unknown AI provider [%s]. Supported: openai, anthropic, cohere, gemini, mistral, xai, ollama, jina, voyageai, elevenlabs.',
                $name
            )),
        };
    }

    /** @param array<string, mixed> $config */
    private function assertOpenAiCompatibleBaseUrl(string $name, array $config): void
    {
        if (! in_array($name, ['jina', 'voyageai', 'elevenlabs'], true)) {
            return;
        }

        $base = isset($config['base_url']) ? trim((string) $config['base_url']) : '';
        if ($base === '') {
            throw new InvalidArgumentException(
                sprintf(
                    'AI provider [%s] requires base_url to an OpenAI-compatible chat API (POST .../v1/chat/completions).',
                    $name
                )
            );
        }
    }
}
