<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Tests\Integration;

use EazyMatch\WordPress\Forms\Apply\ApplyForm;
use EazyMatch\WordPress\Forms\Company\CompanyForm;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Security\Altcha;
use EazyMatch\WordPress\Tests\TestCase;

/**
 * Wat een sollicitatie en een bedrijfsinschrijving naar Core sturen, moet gelijk zijn aan 7.x.
 * De verwachte payloads in tests/fixtures/7x/ zijn opgenomen met de oude plugin (tests/parity/).
 */
final class SubmissionParityTest extends TestCase
{
    private const APPLICANT = [
        'gender' => 'f', 'firstname' => 'Fleur', 'middlename' => 'van', 'lastname' => 'Testen', 'zipcode' => '1234AB', 'housenumber' => '12', 'extension' => 'a',
        'city' => 'Testdorp', 'nationality_id' => '', 'maritalstatus_id' => '', 'title' => 'Verpleegkundige', 'phonenumber' => '0612345678',
        'phonenumber2' => '0201234567', 'email' => 'open@example.invalid', 'birthdate-year' => '1990', 'birthdate-month' => '04', 'birthdate-day' => '03',
        'birthdate' => '1990-04-03', 'schoolingtype_id' => '', 'searchlocation' => 'Utrecht', 'availablehours' => '32', 'salary' => '3500',
        'contactvia' => 'Website', 'emol-avg-check' => 'on', 'motivation' => "Ik wil graag reageren.\r\nTweede regel.", // een browser stuurt CRLF
    ];

    private const COMPANY = [
        'gender' => 'm', 'name' => 'Testbedrijf BV', 'firstname' => 'Kees', 'middlename' => '', 'lastname' => 'Klant', 'zipcode' => '3511AB', 'housenumber' => '1',
        'extension' => '', 'city' => 'Utrecht', 'email' => 'kees2@example.invalid', 'phonenumber' => '0301234567', 'department' => 'HR', 'coc' => '12345678',
        'jobName' => 'Teamleider zorg', 'motivation' => 'Wij zoeken iemand.',
    ];

    public function set_up(): void
    {
        parent::set_up();
        foreach ((array) json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/fixtures/site-options.json'), true) as $name => $value) {
            update_option($name, $value);
        }
        $this->responses['tool.getAddressByZipcode'] = static fn (string $zipcode): ?array => $zipcode === '3511AB'
            ? ['street' => 'Oudegracht', 'zipcode' => '3511AB', 'city' => 'Utrecht', 'province_id' => 1, 'country_id' => 1, 'region_id' => null]
            : null;
        $this->responses['applicant.subscription'] = true;
        $this->responses['company.subscription'] = true;
        $_SERVER['REQUEST_METHOD'] = 'POST';
    }

    public function test_open_application_matches_7x(): void
    {
        $_POST = self::APPLICANT + ['EMOL_apply' => 'EMOL_apply', 'job_id' => '0', 'altcha' => self::altcha()];

        $response = Plugin::get(ApplyForm::class)->handle();

        self::assertSame(303, $response->status, 'Na een geslaagde sollicitatie volgt een redirect.');
        $this->assertSameAs7x('post-open-sollicitatie', 'applicant', 'subscription');
    }

    public function test_company_request_for_a_candidate_matches_7x(): void
    {
        $_POST = self::COMPANY + ['EMOL_react' => 'EMOL_react', 'applicantId' => '3', 'altcha' => self::altcha()];

        $response = Plugin::get(CompanyForm::class)->handle(3);

        self::assertSame(303, $response->status);
        $this->assertSameAs7x('post-bedrijf-reactie-kandidaat', 'company', 'subscription');
    }

    public function test_honeypot_sends_nothing(): void
    {
        $_POST = self::APPLICANT + ['EMOL_apply' => 'EMOL_apply', 'job_id' => '0', 'emol_website' => 'https://spam.example'];

        $response = Plugin::get(ApplyForm::class)->handle();

        self::assertSame(303, $response->status, 'Een bot krijgt dezelfde bedankpagina.');
        self::assertSame([], $this->callsTo('applicant', 'subscription'));
    }

    public function test_without_altcha_nothing_is_sent(): void
    {
        $_POST = self::APPLICANT + ['EMOL_apply' => 'EMOL_apply', 'job_id' => '0'];

        $response = Plugin::get(ApplyForm::class)->handle();

        self::assertSame(422, $response->status);
        self::assertSame([], $this->callsTo('applicant', 'subscription'));
    }

    private function assertSameAs7x(string $fixture, string $service, string $method): void
    {
        $expected = array_values(array_filter(
            (array) json_decode((string) file_get_contents(dirname(__DIR__, 2) . "/fixtures/7x/{$fixture}.json"), true),
            static fn (array $call): bool => $call['svc'] === $service && $call['op'] === $method,
        ));
        $actual = $this->callsTo($service, $method);

        self::assertCount(1, $actual);
        self::assertSame(self::normalize($expected[0]['args']), self::normalize($actual[0]['args']));
    }

    /** Tijdelijke negatieve id's, datums van vandaag en het websiteadres verschillen per run. */
    private static function normalize(mixed $value): mixed
    {
        $ids = [];
        $walk = static function (mixed $v) use (&$walk, &$ids): mixed {
            if (is_array($v)) {
                return array_map($walk, $v);
            }
            if (is_int($v) && $v < 0 && $v > -100000) {
                return $ids[$v] ??= 'TMP' . count($ids);
            }
            if (is_string($v) && preg_match('/^20\d{6}$/', $v)) {
                return 'DATE';
            }
            if (is_string($v)) {
                // Het websiteadres (met of zonder schema) van de opname en van de testsite.
                return str_replace(['127.0.0.1:8080', '127.0.0.1:8081', 'example.org'], 'HOST', (string) preg_replace('#https?://[^/\s]+#', 'HOST', $v));
            }

            return $v;
        };

        return $walk($value);
    }

    private static function altcha(): string
    {
        $challenge = (new Altcha())->challenge();
        for ($n = 0; $n <= (int) $challenge['maxnumber']; $n++) {
            if (hash('sha256', $challenge['salt'] . $n) === $challenge['challenge']) {
                return base64_encode((string) wp_json_encode(['algorithm' => 'SHA-256', 'challenge' => $challenge['challenge'], 'number' => $n, 'salt' => $challenge['salt'], 'signature' => $challenge['signature']]));
            }
        }

        return '';
    }
}
