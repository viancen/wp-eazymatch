<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Jobs;

/**
 * Het attribuut `job-teaser-text` van de overzichten: één tekstblok (op id of titel) als korte tekst in
 * plaats van de omschrijving. Gelijk aan `emol_jobteaser` uit 7.x.
 */
final class JobTeaser
{
    public const ATTRIBUTE = 'job-teaser-text';

    /** @param array<string, mixed>|string $atts */
    public static function fromAtts(array|string $atts): string
    {
        if (! is_array($atts)) {
            return '';
        }
        foreach ([self::ATTRIBUTE, str_replace('-', '_', self::ATTRIBUTE)] as $name) {
            if (isset($atts[$name]) && trim((string) $atts[$name]) !== '') {
                return trim((string) $atts[$name]);
            }
        }

        return '';
    }

    public static function resolveTitle(string $reference, mixed $definitions): ?string
    {
        $reference = trim($reference);
        if ($reference === '') {
            return null;
        }
        if (! is_numeric($reference)) {
            return $reference;
        }
        if (! is_array($definitions)) {
            return null;
        }
        foreach ($definitions as $definition) {
            if (is_array($definition) && isset($definition['id']) && (string) $definition['id'] === $reference) {
                return isset($definition['label']) ? (string) $definition['label'] : null;
            }
        }

        return null;
    }

    public static function pickText(?string $title, mixed $customTexts): ?string
    {
        if ($title === null || $title === '' || ! is_array($customTexts)) {
            return null;
        }
        $wanted = mb_strtolower(trim($title), 'UTF-8');
        foreach ($customTexts as $text) {
            if (! is_array($text) || ! isset($text['title'])) {
                continue;
            }
            if (mb_strtolower(trim((string) $text['title']), 'UTF-8') !== $wanted) {
                continue;
            }
            $value = (string) ($text['value'] ?? '');

            return trim(wp_strip_all_tags($value)) === '' ? null : $value;
        }

        return null;
    }

    /**
     * @param array<int|string, mixed> $textsPerJob
     *
     * @return array<int|string, string> vacature-id => tekst
     */
    public static function map(string $reference, mixed $definitions, array $textsPerJob): array
    {
        $title = self::resolveTitle($reference, $definitions);
        if ($title === null) {
            return [];
        }
        $result = [];
        foreach ($textsPerJob as $jobId => $texts) {
            $text = self::pickText($title, $texts);
            if ($text !== null) {
                $result[$jobId] = $text;
            }
        }

        return $result;
    }
}
