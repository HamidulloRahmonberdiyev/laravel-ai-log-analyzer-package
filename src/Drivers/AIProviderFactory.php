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

        return match ($name) {
            'openai' => new OpenAIDriver($providerConfig),
            'ollama' => new OllamaDriver($providerConfig),
            default => throw new InvalidArgumentException(sprintf('Unknown AI provider [%s].', $name)),
        };
    }
}
