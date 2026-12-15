<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Jobs;

use EazyMatch\WordPress\Support\Markdown;

/**
 * Welke tekstblokken van een vacature zichtbaar zijn, op de detailpagina en in overzichten. Gelijk aan
 * `emol_jobtext` uit 7.x.
 *
 * Optie `emol_job_text_display`, per originele titel uit Core:
 *     ['Functieomschrijving' => ['detail' => 1, 'list' => 0]]
 * Zonder opgeslagen waarden: detailpagina aan, overzicht uit.
 */
final class JobTexts
{
    public const OPTION = 'emol_job_text_display';
    public const DESC_OPTION = 'emol_job_description_display';
    public const DETAIL = 'detail';
    public const LIST = 'list';

    public static function defaultOn(string $context): bool
    {
        return $context === self::DETAIL;
    }

    /** @return array<string, mixed> */
    public static function displayMap(): array
    {
        $map = self::normalize(get_option(self::OPTION));

        return self::allFlagsOff($map) ? [] : $map;
    }

    /** Een kaart met alleen nullen kwam van een oude opslagfout; die geldt als niet ingesteld. */
    public static function allFlagsOff(array $map): bool
    {
        if ($map === []) {
            return false;
        }
        foreach ($map as $flags) {
            if (! is_array($flags)) {
                continue;
            }
            if (self::flagIsOn($flags[self::DETAIL] ?? 0) || self::flagIsOn($flags[self::LIST] ?? 0)) {
                return false;
            }
        }

        return true;
    }

    public static function isVisible(string $title, string $context, ?array $map = null): bool
    {
        $map ??= self::displayMap();
        if ($map === []) {
            return self::defaultOn($context);
        }
        $wanted = self::normalizeTitle($title);
        foreach ($map as $label => $flags) {
            if (self::normalizeTitle((string) $label) !== $wanted) {
                continue;
            }
            if (! is_array($flags) || ! array_key_exists($context, $flags)) {
                return self::defaultOn($context);
            }

            return self::flagIsOn($flags[$context]);
        }

        return self::defaultOn($context);
    }

    public static function hasVisibleIn(string $context, ?array $map = null): bool
    {
        $map ??= self::displayMap();
        if ($map === []) {
            return self::defaultOn($context);
        }
        foreach (array_keys($map) as $label) {
            if (self::isVisible((string) $label, $context, $map)) {
                return true;
            }
        }

        return false;
    }

    /**
     * De korte omschrijving (geen tekstblok). Overzicht standaard aan; detail standaard uit, tenzij
     * aangezet of de oude schakelaar `emol_job_search_desc` aan stond.
     */
    public static function descriptionVisible(string $context): bool
    {
        $saved = self::normalize(get_option(self::DESC_OPTION));
        if (array_key_exists(self::DETAIL, $saved) || array_key_exists(self::LIST, $saved)) {
            if (! array_key_exists($context, $saved)) {
                return $context === self::LIST;
            }

            return self::flagIsOn($saved[$context]);
        }

        $legacy = get_option('emol_job_search_desc');
        if ($legacy === '1' || $legacy === 1) {
            return true;
        }
        if ($legacy === '0' || $legacy === 0) {
            return false;
        }

        return $context === self::LIST;
    }

    /** @return array{detail: bool, list: bool} */
    public static function descriptionFlags(): array
    {
        return ['detail' => self::descriptionVisible(self::DETAIL), 'list' => self::descriptionVisible(self::LIST)];
    }

    /**
     * @return list<array{title: string, value: string}>
     */
    public static function filterBlocks(mixed $blocks, string $context, ?array $map = null): array
    {
        if (! is_array($blocks)) {
            return [];
        }
        $map ??= self::displayMap();
        $result = [];
        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }
            $title = self::blockTitle($block);
            if ($title === '' || ! self::isVisible($title, $context, $map)) {
                continue;
            }
            $value = (string) ($block['value'] ?? '');
            if (trim(wp_strip_all_tags($value)) === '') {
                continue;
            }
            $result[] = ['title' => $title, 'value' => $value];
        }

        return $result;
    }

    /**
     * @param array<int|string, mixed> $textsPerJob vacature-id => getCustomTexts
     *
     * @return array<int|string, list<array{title: string, value: string}>>
     */
    public static function filterAll(array $textsPerJob, string $context): array
    {
        $map = self::displayMap();
        $result = [];
        foreach ($textsPerJob as $jobId => $blocks) {
            $filtered = self::filterBlocks($blocks, $context, $map);
            if ($filtered !== []) {
                $result[$jobId] = $filtered;
            }
        }

        return $result;
    }

    /** Tekst van een blok voor weergave: optioneel HTML gestript, opsommingen als lijst. */
    public static function blockHtml(string $value): string
    {
        if ((string) get_option('emol_strip_html') === '1') {
            $value = strip_tags($value, '<ul><li><br><p><strong><em><ol><img>');
        }

        return Markdown::parseLists(nl2br($value));
    }

    public static function blockTitle(array $block): string
    {
        foreach (['title', 'label', 'name'] as $key) {
            if (isset($block[$key]) && trim((string) $block[$key]) !== '') {
                return (string) $block[$key];
            }
        }

        return '';
    }

    /** Eigen titel uit het beheer (`emol_job_texts`), anders de titel uit Core. */
    public static function remapTitle(string $title): string
    {
        $labels = self::normalize(get_option('emol_job_texts'));
        if (isset($labels[$title]) && (string) $labels[$title] !== '') {
            return (string) $labels[$title];
        }

        return $title;
    }

    public static function flagIsOn(mixed $value): bool
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if (self::flagIsOn($item)) {
                    return true;
                }
            }

            return false;
        }

        return $value === 1 || $value === '1' || $value === true || $value === 'true';
    }

    /** @return array<mixed> */
    private static function normalize(mixed $raw): array
    {
        if (is_string($raw) && $raw !== '') {
            $raw = maybe_unserialize($raw);
        }

        return is_array($raw) ? $raw : [];
    }

    private static function normalizeTitle(string $title): string
    {
        return mb_strtolower(trim($title), 'UTF-8');
    }
}
