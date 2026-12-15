<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Forms;

/** Waarden en fouten van een formulier dat (opnieuw) getoond wordt. */
final class FormState
{
    /**
     * @param array<string, mixed>  $values naam => waarde
     * @param array<string, string> $errors veldnaam (of '_form') => melding
     */
    public function __construct(public array $values = [], public array $errors = [])
    {
    }

    public function value(string $name, mixed $default = ''): mixed
    {
        return $this->values[$name] ?? $default;
    }

    public function error(string $name): ?string
    {
        return $this->errors[$name] ?? null;
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function addError(string $name, string $message): void
    {
        $this->errors[$name] ??= $message;
    }

    /**
     * Controleert verplichte velden en e-mailadressen.
     *
     * @param list<Field> $fields
     */
    public function validate(array $fields): void
    {
        foreach ($fields as $field) {
            foreach ($field->inputs() as $input) {
                $this->validateField($input);
            }
        }
    }

    private function validateField(Field $field): void
    {
        $value = $this->values[$field->name] ?? null;
        if ($field->type === 'date') {
            $parts = [$this->values[$field->name . '-day'] ?? '', $this->values[$field->name . '-month'] ?? '', $this->values[$field->name . '-year'] ?? ''];
            $filled = array_filter($parts, static fn ($part) => (string) $part !== '');
            if ($filled === []) {
                if ($field->required) {
                    $this->addError($field->name, __('This field is required.', 'wp-eazymatch'));
                }

                return;
            }
            if (count($filled) < 3 || ! checkdate((int) $parts[1], (int) $parts[0], (int) $parts[2]) || (int) $parts[2] < 1900) {
                $this->addError($field->name, __('Enter a valid date.', 'wp-eazymatch'));
            }

            return;
        }
        if ($field->type === 'file') {
            return; // Gecontroleerd bij het inlezen (Uploads).
        }

        $empty = is_array($value) ? array_filter($value, static fn ($v) => (string) $v !== '') === [] : trim((string) $value) === '';
        if ($empty) {
            if ($field->required) {
                $this->addError($field->name, __('This field is required.', 'wp-eazymatch'));
            }

            return;
        }
        if ($field->type === 'email' && ! is_email((string) $value)) {
            $this->addError($field->name, __('Enter a valid email address.', 'wp-eazymatch'));
        }
    }
}
