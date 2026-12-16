<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Core;

use EazyMatch\WordPress\Cache\ApiCache;
use EazyMatch\WordPress\Settings\Options;

/**
 * De gegevens van het eigen bedrijf uit EazyMatch (`licence.websiteProfile`): naam, KvK, adres, e-mail en
 * telefoon. Ze vullen het bedrijfsadres (Google for Jobs, feeds) en de verantwoordelijke in de
 * privacyverklaring. Een ingevuld WordPress-veld gaat voor (uitzondering); leeg = uit EazyMatch.
 *
 * Bij meer vestigingen kiest de beheerder welke (`emol_profile_company_id`), standaard het hoofdbedrijf.
 * Een oudere Core zonder deze methode geeft niets terug; dan gelden alleen de WordPress-velden, zoals in 7.x.
 */
final class CompanyProfile
{
    public const COMPANY_OPTION = 'emol_profile_company_id';
    private const TTL = 6 * HOUR_IN_SECONDS;

    /** @var list<array<string, mixed>>|null */
    private ?array $profiles = null;

    public function __construct(private readonly ApiCache $cache)
    {
    }

    /** Alle gelicenseerde bedrijven (vestigingen). @return list<array<string, mixed>> */
    public function companies(): array
    {
        if ($this->profiles !== null) {
            return $this->profiles;
        }
        $result = $this->cache->tryRemember('licence', 'websiteProfile', [], null, self::TTL);

        return $this->profiles = is_array($result) ? array_values(array_filter($result, 'is_array')) : [];
    }

    /** Het gekozen bedrijf, of het hoofdbedrijf. @return array<string, mixed>|null */
    public function company(): ?array
    {
        $companies = $this->companies();
        $chosen = Options::int(self::COMPANY_OPTION);
        foreach ($companies as $company) {
            if ($chosen > 0 && (int) ($company['id'] ?? 0) === $chosen) {
                return $company;
            }
        }
        foreach ($companies as $company) {
            if (! empty($company['main'])) {
                return $company;
            }
        }

        return $companies[0] ?? null;
    }

    public function name(): string
    {
        return (string) ($this->company()['name'] ?? '');
    }

    public function email(): string
    {
        return (string) ($this->company()['email'] ?? '');
    }

    public function phone(): string
    {
        return (string) ($this->company()['phone'] ?? '');
    }

    /**
     * Het bedrijfsadres zoals de site het gebruikt: per veld de WordPress-instelling als die is ingevuld,
     * anders uit EazyMatch.
     *
     * @return array{street: string, zipcode: string, city: string, region: string, country: string}
     */
    public function address(): array
    {
        $core = is_array($this->company()['address'] ?? null) ? $this->company()['address'] : [];
        $street = trim(implode(' ', array_filter([(string) ($core['street'] ?? ''), trim((string) ($core['housenumber'] ?? '') . ' ' . (string) ($core['extension'] ?? ''))])));
        $own = static fn (string $option): string => (string) get_option($option, '');

        return [
            'street' => $own('emol_base_address') ?: $street,
            'zipcode' => $own('emol_base_zipcode') ?: (string) ($core['zipcode'] ?? ''),
            'city' => $own('emol_base_city') ?: (string) ($core['city'] ?? ''),
            'region' => $own('emol_base_region'),
            'country' => $own('emol_base_country') ?: ((string) ($core['country'] ?? '') ?: 'NL'),
        ];
    }

    /** Verantwoordelijke in de privacyverklaring: eigen invulling, anders het bedrijf uit EazyMatch. @return array{name: string, email: string, phone: string} */
    public function privacyContact(): array
    {
        return [
            'name' => Options::string('emol_frm_avg_name') ?: $this->name(),
            'email' => Options::string('emol_frm_avg_email') ?: $this->email(),
            'phone' => Options::string('emol_frm_avg_phone') ?: $this->phone(),
        ];
    }
}
