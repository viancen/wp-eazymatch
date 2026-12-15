<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Accounts\Fields;

use EazyMatch\WordPress\Security\Uploads;

/**
 * Bestand (cv, identiteitsdocument) of foto. De waarde is het bestaande document uit Core; een nieuwe
 * upload staat in `postValue` (naam, type, base64-inhoud).
 */
class FileField extends AccountField
{
    /** @var array{name: string, type: string, content: string}|null */
    private ?array $postValue = null;

    private ?string $error = null;

    /** @param array<string, mixed> $config */
    public function __construct(array $config = [], private readonly string $kind = Uploads::DOCUMENT)
    {
        parent::__construct($config);
    }

    public function template(): string
    {
        return $this->kind === Uploads::IMAGE ? 'picture' : 'file';
    }

    public function setValue(mixed $value): void
    {
        $this->value = $value;
    }

    public function detectPostValue(): void
    {
        if (! Uploads::present($this->name())) {
            return;
        }
        $document = Uploads::read($this->name(), $this->kind);
        if (is_string($document)) {
            $this->error = $document;

            return;
        }
        $this->postValue = $document;
        $this->value = $document;
    }

    /** @return array{name: string, type: string, content: string}|false zoals `getPostValue()` in 7.x */
    public function getPostValue(): array|false
    {
        return $this->postValue ?? false;
    }

    public function isValid(): bool
    {
        return $this->error === null;
    }

    public function error(): ?string
    {
        return $this->error;
    }

    public function accept(): string
    {
        return Uploads::accept($this->kind);
    }

    /** Link naar het bestaande document, als de configuratie een `downloadUrl` heeft. */
    public function downloadLink(): ?array
    {
        $value = $this->value;
        $url = (string) $this->getConfig('downloadUrl', '');
        if ($url === '' || ! is_array($value) || empty($value['id'])) {
            return null;
        }
        $name = (string) ($value['originalname'] ?? $value['name'] ?? '');
        $extension = (string) ($value['extension'] ?? '');

        return ['url' => str_replace('{id}', (string) (int) $value['id'], $url), 'label' => mb_substr($name, 0, 40) . ($extension !== '' ? '.' . $extension : '')];
    }

    /** Huidige foto als data-URI (Core geeft base64). */
    public function pictureSource(): ?string
    {
        $value = $this->value;
        $content = is_string($value) ? $value : (is_array($value) ? (string) ($value['content'] ?? '') : '');

        return $content !== '' ? 'data:image/png;base64,' . preg_replace('/[^A-Za-z0-9+\/=]/', '', $content) : null;
    }
}
