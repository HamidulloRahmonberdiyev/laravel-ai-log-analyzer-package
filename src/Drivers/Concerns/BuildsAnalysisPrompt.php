<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Drivers\Concerns;

use Hamidullo\AILogAnalyzer\Support\ResponseLanguageDirective;
use Illuminate\Support\Facades\Config;
use Throwable;

trait BuildsAnalysisPrompt
{
    private function defaultAnalysisSystemPrompt(): string
    {
        $lang = $this->responseLanguageParagraph();

        return "You are a senior PHP/Laravel engineer. Analyze the log entry briefly: likely cause, severity, and concrete next steps. Reply in plain text, under 4000 characters.\n\n{$lang}";
    }

    private function debuggingChatSystemPrompt(): string
    {
        $lang = $this->responseLanguageParagraph();
        $headings = ResponseLanguageDirective::debuggingHeadingsHint();

        return <<<PROMPT
You are an expert Laravel/PHP debugging assistant. The developer asks a question. You may receive: a recent log excerpt, PHP source snippets from files referenced in the stack trace (and related imports resolved via PSR-4), and a list of migration filenames.

Use the project code snippets to ground your reasoning: cite specific classes/methods/lines when they explain the failure. If snippets are missing or insufficient, say so.

Answer in plain text. Use this structure and these exact section titles (or their localized equivalents per the language rule below):

Possible cause:
<short, concrete hypothesis — tie to actual code paths when snippets are present>

Recent errors show:
<quote or summarize relevant lines from the log excerpt; if the excerpt is empty or unrelated, say so clearly>

Relevant project code:
<how the supplied snippets relate to the error; if no snippets were provided, say what file/class to open first>

Check migration:
<one or more migration basenames from the provided list that plausibly relate to the issue, or "none" / what to search for if none fit>

{$headings}

If evidence is insufficient, say what to run or inspect next (e.g. php artisan migrate:status, tinker, DB schema). Stay under 8000 characters.

{$lang}
PROMPT;
    }

    private function responseLanguageParagraph(): string
    {
        $configured = Config::get('ai-log-analyzer.locale');
        $app = Config::get('app.locale', 'en');

        return ResponseLanguageDirective::forLocale(
            is_string($configured) ? $configured : null,
            is_string($app) ? $app : 'en'
        );
    }

    private function buildUserContent(string $error, array $context): string
    {
        $encoded = $this->safeJsonEncode($context);

        return "Log message:\n{$error}\n\nStructured context (JSON):\n{$encoded}";
    }

    private function buildSingleUserPrompt(string $error, array $context): string
    {
        $encoded = $this->safeJsonEncode($context);

        return <<<PROMPT
{$this->defaultAnalysisSystemPrompt()}

Log message:
{$error}

Structured context (JSON):
{$encoded}
PROMPT;
    }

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

    private function buildDebuggingChatUserMessage(string $question, array $context): string
    {
        $q = trim($question);
        $blocks = ["Developer question:\n" . ($q !== '' ? $q : '(empty)')];

        $excerpt = isset($context['recent_log_excerpt']) ? trim((string) $context['recent_log_excerpt']) : '';
        if ($excerpt !== '') {
            $blocks[] = "Recent log excerpt (may be truncated):\n" . $excerpt;
        } else {
            $blocks[] = 'Recent log excerpt: (empty — log file missing, unreadable, or not configured)';
        }

        $files = $context['migration_files'] ?? [];
        if (is_array($files) && $files !== []) {
            $list = implode("\n", array_values(array_filter(array_map(static fn (mixed $f): string => (string) $f, $files))));
            $blocks[] = "Migration filenames (newest first, limited):\n" . $list;
        } else {
            $blocks[] = 'Migration filenames: (none listed or directory empty)';
        }

        $code = isset($context['project_code_snippets']) ? trim((string) $context['project_code_snippets']) : '';
        if ($code !== '') {
            $blocks[] = "Project code (from log stack traces + related imports; may be truncated):\n" . $code;
        } else {
            $blocks[] = 'Project code: (none — no .php paths found in log/question, or paths were not readable / not under allowed project roots)';
        }

        return implode("\n\n---\n\n", $blocks);
    }
}
