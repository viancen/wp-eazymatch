<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Forms;

/**
 * Eén veld in een publiek formulier. De `name` is die van 7.x, zodat eigen scripts en de verwerking gelijk
 * blijven; `row` is het oude id van de rij (`emol-firstname-row`), voor bestaande CSS.
 *
 * Soorten: text, email, tel, password, number, textarea, select, radios, checkboxes, file, date (drie velden
 * dag/maand/jaar), consent, group (meerdere velden onder één legend), display (alleen tekst).
 */
final class Field
{
    /**
     * @param array<string, string>  $options    waarde => label (select, radios, checkboxes)
     * @param array<string, string>  $attributes extra HTML-attributen (autocomplete, inputmode, accept …)
     * @param list<Field>            $children   velden van een group
     */
    public function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly string $label,
        public readonly bool $required = false,
        public readonly array $options = [],
        public readonly array $attributes = [],
        public readonly string $id = '',
        public readonly string $row = '',
        public readonly string $help = '',
        public readonly array $children = [],
        public readonly string $placeholder = '',
        public readonly string $html = '',
        public readonly string $width = '',
    ) {
    }

    public function id(): string
    {
        return $this->id !== '' ? $this->id : 'emol-' . str_replace(['[', ']'], ['-', ''], $this->name);
    }

    /** De velden die waarden posten (een group levert die van zijn kinderen). @return list<Field> */
    public function inputs(): array
    {
        if ($this->type === 'group') {
            return array_merge(...array_map(static fn (Field $child): array => $child->inputs(), $this->children));
        }

        return $this->type === 'display' ? [] : [$this];
    }

    /** `yes` = tonen, `yes_req` = tonen en verplicht, leeg = verbergen (instellingen Formulieren). */
    public static function visible(mixed $setting): bool
    {
        return is_string($setting) && trim($setting) !== '';
    }

    public static function required(mixed $setting): bool
    {
        return $setting === 'yes_req';
    }
}
