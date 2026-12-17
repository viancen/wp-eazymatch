<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Settings;

use EazyMatch\WordPress\Jobs\JobFilter;

/**
 * Opschonen van de samengestelde instellingen (zoekkenmerken, matchprofielvragen, tekstblokken). Gedeeld
 * door het beheer (RestController) en het importeren van instellingen (Defaults).
 */
final class Sanitize
{
    /** Zoekformulier: kenmerkgroepen met een eigen titel. @return list<array{label: string, competence_id: string}> */
    public static function searchCompetence(mixed $rows): array
    {
        $clean = [];
        foreach ((array) $rows as $row) {
            if (is_array($row) && (int) ($row['competence_id'] ?? 0) > 0) {
                $clean[] = ['label' => sanitize_text_field((string) ($row['label'] ?? '')), 'competence_id' => (string) (int) $row['competence_id']];
            }
        }

        return $clean;
    }

    /** Matchprofielvragen in het sollicitatieformulier. @return list<array<string, string>> */
    public static function applyCompetences(mixed $rows): array
    {
        $clean = [];
        foreach ((array) $rows as $row) {
            if (! is_array($row) || (int) ($row['competence_id'] ?? 0) <= 0) {
                continue;
            }
            $clean[] = [
                'label' => sanitize_text_field((string) ($row['label'] ?? '')),
                'competence_id' => (string) (int) $row['competence_id'],
                'formelement' => ($row['formelement'] ?? '') === 'checkbox' ? 'checkbox' : 'selectbox',
                'required' => ($row['required'] ?? '') === 'no' ? 'no' : 'yes',
            ];
        }

        return $clean;
    }

    /** Andere namen voor tekstblokken (originele titel => naam op de site). @return array<string, string> */
    public static function textAliases(mixed $texts): array
    {
        $clean = [];
        foreach ((array) $texts as $label => $alias) {
            $clean[sanitize_text_field((string) $label)] = sanitize_text_field((string) $alias);
        }

        return $clean;
    }

    /** Waar elk tekstblok zichtbaar is. @return array<string, array{detail: int, list: int}> */
    public static function textDisplay(mixed $display): array
    {
        $clean = [];
        foreach ((array) $display as $label => $flags) {
            $clean[sanitize_text_field((string) $label)] = self::flags($flags);
        }

        return $clean;
    }

    /** @return array{detail: int, list: int} */
    public static function flags(mixed $flags): array
    {
        $flags = (array) $flags;

        return ['detail' => empty($flags['detail']) ? 0 : 1, 'list' => empty($flags['list']) ? 0 : 1];
    }

    /** Lijst van id's als tekst, zoals 7.x ze bewaarde. @return list<string> */
    public static function idStrings(mixed $ids): array
    {
        return array_map('strval', JobFilter::ids($ids ?? []));
    }

    public static function toggle(mixed $value): string
    {
        return in_array($value, [true, 1, '1', 'on', 'yes'], true) ? '1' : '0';
    }

    /** Formulierveld: '' (nee), 'yes' of 'yes_req' (verplicht). */
    public static function formField(mixed $value): string
    {
        return in_array($value, ['yes', 'yes_req'], true) ? (string) $value : '';
    }

    public static function amount(mixed $value): int
    {
        return max(1, min(100, (int) $value ?: 15));
    }
}
