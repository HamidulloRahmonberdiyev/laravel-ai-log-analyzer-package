<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Support;

/**
 * Builds "respond in language X" instructions for AI prompts.
 */
final class ResponseLanguageDirective
{
    public static function forLocale(?string $locale, ?string $appLocaleFallback = null): string
    {
        $loc = self::normalize($locale);
        if ($loc === '') {
            $loc = self::normalize($appLocaleFallback) ?: 'en';
        }

        if ($loc === 'en') {
            return 'Language: Use English by default for your answer. '
                . 'If the developer question, log message, or context is clearly in Uzbek (Latin or Cyrillic), reply entirely in Uzbek. '
                . 'If clearly in another language, reply in that language.';
        }

        $label = self::languageLabel($loc);

        return "Language: Write your entire answer in {$label}.";
    }

    public static function debuggingHeadingsHint(): string
    {
        return 'If you answer in a non-English language, translate the four section headings accordingly '
            . '(e.g. Uzbek: «Mumkin sabab», «So\'nggi xatolar», «Loyiha kodi», «Migratsiyani tekshiring»).';
    }

    private static function normalize(?string $locale): string
    {
        if ($locale === null || $locale === '') {
            return '';
        }

        return strtolower(trim($locale));
    }

    private static function languageLabel(string $locale): string
    {
        return match ($locale) {
            'uz' => 'Uzbek (Oʻzbek)',
            'ru' => 'Russian',
            'de' => 'German',
            'fr' => 'French',
            'es' => 'Spanish',
            'it' => 'Italian',
            'pt', 'pt_br' => 'Portuguese',
            'tr' => 'Turkish',
            'kk' => 'Kazakh',
            'ky' => 'Kyrgyz',
            default => 'the language matching locale code "' . $locale . '"',
        };
    }
}
