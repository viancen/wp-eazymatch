<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Accounts\Fields;

use EazyMatch\WordPress\View\View;

/**
 * Een veld in een accountformulier (kandidaatprofiel). De configuratie komt uit het beheer
 * (Accountformulieren) en heeft de vorm van 7.x: `id`, `label`, `allowBlank`, `treeroot_id`,
 * `columnConfig`, `mapping`.
 */
abstract class AccountField
{
    protected mixed $value = null;

    /** @param array<string, mixed> $config */
    public function __construct(protected array $config = [])
    {
        if (array_key_exists('value', $this->config)) {
            $this->setValue($this->config['value']);
            unset($this->config['value']);
        }
    }

    /** Naam van het template in `templates/account/fields/`. */
    abstract public function template(): string;

    public function getValue(): mixed
    {
        return $this->value;
    }

    public function setValue(mixed $value): void
    {
        $this->value = is_scalar($value) || $value === null ? (string) $value : '';
    }

    public function getConfig(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->config;
        }

        return array_key_exists($key, $this->config) ? $this->config[$key] : $default;
    }

    public function setConfig(string $key, mixed $value): void
    {
        $this->config[$key] = $value;
    }

    public function id(): string
    {
        return (string) $this->getConfig('id', '');
    }

    public function name(): string
    {
        $name = (string) $this->getConfig('name', '');

        return $name !== '' ? $name : $this->id();
    }

    public function label(): string
    {
        $label = $this->getConfig('label', '');

        return is_string($label) ? $label : '';
    }

    public function required(): bool
    {
        return $this->getConfig('allowBlank', true) === false || $this->getConfig('allowBlank', true) === 'false';
    }

    /** Neemt de geposte waarde over (zonder magic quotes). */
    public function detectPostValue(): void
    {
        $value = self::posted($this->name());
        if ($value !== null) {
            $this->setValue(is_array($value) ? $value : sanitize_textarea_field((string) $value));
        }
    }

    public function isValid(): bool
    {
        if ($this->required()) {
            $value = $this->getValue();

            return is_array($value) ? $value !== [] : trim((string) $value) !== '';
        }

        return true;
    }

    public function render(): string
    {
        return View::render('account/fields/' . $this->template(), ['field' => $this]);
    }

    /** Waarde uit POST voor een naam als `Skill[3][title]`. */
    protected static function posted(string $name): mixed
    {
        // phpcs:disable WordPress.Security.NonceVerification -- gecontroleerd met FormToken in het formulier
        parse_str($name . '=__emol__', $path);
        $source = wp_unslash($_POST);
        // phpcs:enable
        $walk = static function (array $path, mixed $source) use (&$walk): mixed {
            foreach ($path as $key => $rest) {
                if (! is_array($source) || ! array_key_exists($key, $source)) {
                    return null;
                }

                return $rest === '__emol__' ? $source[$key] : $walk($rest, $source[$key]);
            }

            return null;
        };

        return $walk($path, $source);
    }
}
