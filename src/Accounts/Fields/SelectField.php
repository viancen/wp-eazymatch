<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Accounts\Fields;

/** Keuzelijst; de opties komen van een functie (vaste lijst of een lijst uit Core). */
final class SelectField extends AccountField
{
    /** @var (callable(): array<string, string>)|null */
    private $provider;

    /**
     * @param array<string, mixed>                   $config
     * @param callable(): array<string, string>      $provider waarde => label
     */
    public function __construct(array $config, callable $provider)
    {
        parent::__construct($config);
        $this->provider = $provider;
    }

    public function template(): string
    {
        return 'select';
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return ($this->provider)();
    }
}
