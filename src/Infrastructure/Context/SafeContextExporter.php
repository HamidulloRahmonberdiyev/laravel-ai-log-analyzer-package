<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Infrastructure\Context;

use Hamidullo\AILogAnalyzer\Contracts\Context\ContextExporterInterface;

final class SafeContextExporter implements ContextExporterInterface
{
    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function export(array $context): array
    {
        /** @var array<string, mixed> */
        $walked = $this->walk($context, 0);

        return is_array($walked) ? $walked : [];
    }

    private function walk(mixed $value, int $depth): mixed
    {
        if ($depth > 10) {
            return '[max depth]';
        }

        if ($value === null || is_bool($value) || is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_string($value)) {
            if (strlen($value) > 20000) {
                return substr($value, 0, 20000) . '… [truncated]';
            }

            return $value;
        }

        if ($value instanceof \Throwable) {
            return [
                'class' => $value::class,
                'message' => $value->getMessage(),
                'file' => $value->getFile(),
                'line' => $value->getLine(),
            ];
        }

        if (is_object($value)) {
            if (method_exists($value, 'toArray')) {
                try {
                    /** @var mixed $arr */
                    $arr = $value->toArray();

                    return is_array($arr) ? $this->walk($arr, $depth + 1) : $value::class;
                } catch (\Throwable) {
                    return $value::class;
                }
            }

            if (method_exists($value, '__toString')) {
                try {
                    return (string) $value;
                } catch (\Throwable) {
                    return $value::class;
                }
            }

            return $value::class;
        }

        if (is_array($value)) {
            $out = [];

            foreach ($value as $k => $v) {
                $key = is_string($k) || is_int($k) ? (string) $k : 'key';
                $out[$key] = $this->walk($v, $depth + 1);
            }

            return $out;
        }

        return '[unsupported]';
    }
}
