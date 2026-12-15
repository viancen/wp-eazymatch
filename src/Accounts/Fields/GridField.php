<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Accounts\Fields;

/**
 * Tabel met regels (opleidingen, werkervaring, vaardigheden, documenten). Kolommen komen van een fabriek;
 * de namen zijn die van 7.x: `{id}[{rij}][{kolom}]`, bestanden `{id}_{rij}_{kolom}`.
 */
final class GridField extends AccountField
{
    /** @var list<array<string, AccountField>> */
    private array $rows = [];

    private int $counter = -1;

    /** @var (callable(array<string, mixed>, string, string): array<string, AccountField>)|null */
    private $columns;

    /**
     * @param array<string, mixed>                                                      $config
     * @param callable(array<string, mixed> $values, string $name, string $id): array<string, AccountField> $columns
     */
    public function __construct(array $config, callable $columns)
    {
        $this->columns = $columns;
        parent::__construct($config);
    }

    public function template(): string
    {
        return 'grid';
    }

    public function setValue(mixed $value): void
    {
        $rows = [];
        foreach (is_array($value) ? $value : [] as $rowId => $row) {
            if ($rowId === 'templateid' || ! is_array($row)) {
                continue;
            }
            if (isset($row['Document'])) {
                $row['document'] = $row['Document'];
                unset($row['Document']);
            }
            if (! self::isEmptyRow($row)) {
                $rows[] = $this->createRow($row, (string) $rowId);
            }
        }
        $this->rows = $rows;
    }

    public function detectPostValue(): void
    {
        $posted = self::posted($this->name());
        if (is_array($posted)) {
            $this->setValue(array_map(static fn ($row) => is_array($row) ? array_map(static fn ($v) => is_scalar($v) ? sanitize_textarea_field((string) $v) : $v, $row) : $row, $posted));
        } else {
            $this->rows = [];
        }
    }

    public function getValue(): mixed
    {
        $value = [];
        foreach ($this->rows as $row) {
            $rowValue = [];
            foreach ($row as $column => $field) {
                $rowValue[$column] = $field instanceof FileField ? $field->getPostValue() : $field->getValue();
            }
            $value[] = $rowValue;
        }

        return $value;
    }

    public function isValid(): bool
    {
        foreach ($this->rows as $row) {
            foreach ($row as $field) {
                if (! $field->isValid()) {
                    return false;
                }
            }
        }

        return true;
    }

    /** @return list<array<string, AccountField>> */
    public function rows(): array
    {
        return $this->rows;
    }

    /** @return array<string, AccountField> */
    public function templateRow(): array
    {
        return $this->createRow([], 'templateid');
    }

    /** @return array<string, AccountField> */
    public function emptyRow(): array
    {
        return $this->createRow([], 'new');
    }

    /** Kolomkoppen (verborgen kolommen en kolommen zonder label vallen weg). @return array<string, string> */
    public function headers(): array
    {
        $headers = [];
        foreach ($this->templateRow() as $column => $field) {
            if ($field instanceof InputField && $field->inputType() === 'hidden') {
                continue;
            }
            $headers[$column] = $field->label();
        }

        return $headers;
    }

    /** @param array<string, mixed> $values @return array<string, AccountField> */
    private function createRow(array $values, string $rowId): array
    {
        if ($rowId === '') {
            $rowId = (string) ++$this->counter;
        }
        $fields = ($this->columns)($values, $this->id() . '[' . $rowId . ']', $this->id() . '_' . $rowId);
        $columnConfig = (array) $this->getConfig('columnConfig', []);
        foreach ($fields as $column => $field) {
            $label = $columnConfig[$column]['label'] ?? null;
            if (is_string($label) && $label !== '') {
                $field->setConfig('label', $label);
            }
            if ($field instanceof FileField) {
                $field->setConfig('name', $this->id() . '_' . $rowId . '_' . $column);
                if ($rowId !== 'templateid') {
                    $field->detectPostValue();
                }
            }
        }

        return $fields;
    }

    /** @param array<string, mixed> $row */
    private static function isEmptyRow(array $row): bool
    {
        foreach ($row as $column => $value) {
            if ($column !== 'id' && ! empty($value)) {
                return false;
            }
        }

        return true;
    }
}
