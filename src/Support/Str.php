<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Support;

final class Str
{
    /** Slug voor in een URL, gelijk aan `eazymatch_friendly_seo_string()` uit 7.x. */
    public static function slug(string $input, string $delimiter = '-'): string
    {
        $value = mb_convert_encoding($input, 'UTF-8', 'UTF-8');
        $value = (string) preg_replace('/[^\p{L}\p{Nd}]+/u', $delimiter, $value);
        $value = (string) preg_replace('/(' . preg_quote($delimiter, '/') . '){2,}/', '$1', $value);
        $value = trim($value, $delimiter);

        return mb_strtolower($value, 'UTF-8');
    }

    /**
     * De eerste woorden van een tekst, zoals `emol_firstWords()` in 7.x: alles behalve de laatste twee
     * woorden (die vaak afgebroken zijn).
     */
    public static function firstWords(string $text): string
    {
        $words = explode(' ', $text);
        $count = count($words);
        $result = '';
        $index = 0;
        foreach ($words as $word) {
            $index++;
            if ($index === $count - 1) {
                break;
            }
            $result .= ' ' . $word;
        }

        return trim($result);
    }

    /** Korte platte tekst voor overzichten: HTML eruit, regeleinden eruit, eerste woorden. */
    public static function teaser(string $html): string
    {
        $text = wp_strip_all_tags(nl2br($html));

        return self::firstWords(str_replace(["\r", "\n"], ['', ' '], $text));
    }

    /** Het numerieke id achteraan een slug als `verpleegkundige-12`. */
    public static function idFromSlug(string $value): int
    {
        $parts = explode('-', $value);
        $last = array_pop($parts);

        return is_numeric($last) ? (int) $last : 0;
    }

    public static function isTrue(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'true', 'on', 'yes'], true);
    }
}
