<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Accounts\Fields;

/**
 * Een veld dat uit meerdere invoervelden bestaat, met een record uit Core als waarde: adres,
 * tussenvoegsel + achternaam, e-mailadres, telefoonnummer. Gelijk aan `emol_form_field_eazy_*`.
 */
final class CompositeField extends AccountField
{
    /** @var array<string, InputField> */
    private array $parts = [];

    /**
     * @param array<string, mixed>                                            $config
     * @param array<string, mixed>                                            $defaults lege waarde (alle sleutels van het record)
     * @param array<string, array{type: string, label: string, autocomplete?: string}> $parts    sleutel => invoer
     */
    public function __construct(array $config, private readonly array $defaults, array $parts)
    {
        parent::__construct($config);
        $this->value = $defaults;
        foreach ($parts as $key => $part) {
            $this->parts[$key] = new InputField([
                'id' => $this->name() . $key,
                'label' => $part['label'],
                'autocomplete' => $part['autocomplete'] ?? '',
            ], $part['type']);
        }
    }

    public function template(): string
    {
        return 'composite';
    }

    public function setValue(mixed $value): void
    {
        $record = is_array($value) ? $value : [];
        $this->value = array_merge($this->defaults, $record);
        foreach ($this->parts as $key => $part) {
            $part->setValue($record[$key] ?? null);
        }
    }

    public function getValue(): mixed
    {
        $value = is_array($this->value) ? $this->value : $this->defaults;
        foreach ($this->parts as $key => $part) {
            $value[$key] = $part->getValue();
        }

        return $value;
    }

    public function detectPostValue(): void
    {
        foreach ($this->parts as $part) {
            $part->detectPostValue();
        }
    }

    public function isValid(): bool
    {
        foreach ($this->parts as $part) {
            if (! $part->isValid()) {
                return false;
            }
        }

        return true;
    }

    /** @return array<string, InputField> */
    public function parts(): array
    {
        return $this->parts;
    }
}
