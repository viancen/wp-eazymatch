<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Accounts\Fields;

/** Tekst, e-mail, telefoon, datum of verborgen veld. */
class InputField extends AccountField
{
    /** @param array<string, mixed> $config */
    public function __construct(array $config = [], protected string $inputType = 'text')
    {
        parent::__construct($config);
    }

    public function template(): string
    {
        return $this->inputType === 'hidden' ? 'hidden' : 'input';
    }

    public function inputType(): string
    {
        return $this->inputType;
    }

    /** Datums uit Core (`2026-01-31 00:00:00`, `0000-00-00`) als `Y-m-d` voor `<input type="date">`. */
    public function displayValue(): string
    {
        $value = (string) $this->getValue();
        if ($this->inputType === 'date') {
            if ($value === '' || str_starts_with($value, '0000')) {
                return '';
            }

            return substr($value, 0, 10);
        }

        return $value;
    }

    public function isValid(): bool
    {
        if (! parent::isValid()) {
            return false;
        }
        $value = trim((string) $this->getValue());

        return $this->inputType !== 'email' || $value === '' || is_email($value) !== false;
    }
}
