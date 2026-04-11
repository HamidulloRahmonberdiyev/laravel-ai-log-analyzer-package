<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Infrastructure\Context;

use Hamidullo\AILogAnalyzer\Contracts\Context\ContextSanitizerInterface;

final class DefaultContextSanitizer implements ContextSanitizerInterface
{
    /**
     * @param array<string, mixed> $context
     * @param list<string> $redactKeys
     * @return array<string, mixed>
     */
    public function sanitize(array $context, array $redactKeys): array
    {
        $lower = array_map(static fn (string $k): string => strtolower($k), $redactKeys);

        return $this->walk($context, $lower);
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string> $redactKeysLower
     * @return array<string, mixed>
     */
    private function walk(array $data, array $redactKeysLower): array
    {
        $out = [];

        foreach ($data as $key => $value) {
            $keyStr = is_string($key) ? strtolower($key) : (string) $key;

            foreach ($redactKeysLower as $needle) {
                if ($needle !== '' && str_contains($keyStr, $needle)) {
                    $out[$key] = '[REDACTED]';
                    continue 2;
                }
            }

            if (is_array($value)) {
                /** @var array<string, mixed> $value */
                $out[$key] = $this->walk($value, $redactKeysLower);
            } elseif ($value instanceof \Throwable) {
                $out[$key] = [
                    'class' => $value::class,
                    'message' => $value->getMessage(),
                    'file' => $value->getFile(),
                    'line' => $value->getLine(),
                ];
            } else {
                $out[$key] = $value;
            }
        }

        return $out;
    }
}
