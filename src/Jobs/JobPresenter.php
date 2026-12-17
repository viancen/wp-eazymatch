<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Jobs;

use EazyMatch\WordPress\Cache\ApiCache;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\Support\Str;

/** Zet een vacature uit Core om naar de gegevens die de templates nodig hebben. */
final class JobPresenter
{
    /**
     * @param array<string, mixed> $job
     * @param list<array{title: string, value: string}> $listBlocks
     *
     * @return array<string, mixed>
     */
    public static function listItem(array $job, int $index, ?string $teaser, array $listBlocks): array
    {
        $showDescription = JobTexts::descriptionVisible(JobTexts::LIST);
        $text = '';
        $isTeaser = false;
        if ($showDescription) {
            $text = (string) ($job['description'] ?? '');
            if ($teaser !== null && trim(wp_strip_all_tags($teaser)) !== '') {
                $text = $teaser;
                $isTeaser = true;
            }
            $text = Str::teaser($text);
        }

        return [
            'job' => $job,
            'id' => (int) ($job['id'] ?? 0),
            'name' => (string) ($job['name'] ?? ''),
            'url' => Urls::job($job),
            'apply_url' => Urls::apply($job),
            'parity' => $index % 2 === 0 ? 'emol-odd' : 'emol-even',
            'status_classes' => self::statusClasses($job, 'emol-job-status-'),
            'logo' => Options::bool('emol_job_search_logo') ? self::logo($job) : null, // geen lege placeholder meer
            'competences' => self::competenceSections($job),
            'show_description' => $showDescription,
            'description' => $text,
            'is_teaser' => $isTeaser,
            'blocks' => array_map(static fn (array $block): array => [
                'title' => JobTexts::remapTitle($block['title']),
                'text' => Str::teaser($block['value']),
            ], $listBlocks),
            'region' => Options::bool('emol_job_search_region') ? (string) ($job['Address']['Region']['name'] ?? '') : '',
            'city' => Options::bool('emol_job_search_city') ? (string) ($job['Address']['city'] ?? '') : '',
            'date' => Options::bool('emol_job_search_date') ? self::date($job['startpublished'] ?? null) : '',
            'startdate' => Options::bool('emol_job_search_startdate') ? self::date($job['startdate'] ?? null) : '',
            'enddate' => Options::bool('emol_job_search_enddate') ? self::date($job['enddate'] ?? null) : '',
            'hours' => Options::bool('emol_job_search_hours') ? (string) ($job['hours'] ?? '') : '',
        ];
    }

    /**
     * @param array{job: array<string, mixed>, texts: list<array<string, mixed>>, competences: list<array<string, mixed>>} $detail
     *
     * @return array<string, mixed>
     */
    public static function detail(array $detail): array
    {
        $job = $detail['job'];
        $date = self::date($job['startpublished'] ?? null);
        if ($date === '') {
            $date = self::date($job['created'] ?? null);
        }
        $email = Options::string('emol_apply_email');

        return [
            'job' => $job,
            'id' => (int) $job['id'],
            'name' => (string) ($job['name'] ?? ''),
            'url' => Urls::job($job),
            'apply_url' => Urls::apply($job),
            'apply_email' => $email !== '' ? [
                'href' => 'mailto:' . $email . '?subject=' . rawurlencode((string) ($job['name'] ?? '')),
                'label' => Options::string('emol_apply_email_text'),
            ] : null,
            'status_classes' => self::statusClasses($job, 'emol-job-status-'),
            'status_sub_classes' => self::statusClasses($job, 'emol-job-status-sub-'),
            'logo' => Options::bool('emol_job_search_logo') ? self::logo($job) : null,
            'description' => JobTexts::descriptionVisible(JobTexts::DETAIL) ? Str::firstWords(trim((string) ($job['description'] ?? ''))) : '',
            'code' => (string) ($job['shortcode'] ?? 'V' . sprintf('%05d', (int) $job['id'])),
            'region' => (string) ($job['Address']['Region']['name'] ?? ''),
            'date' => $date,
            'blocks' => array_map(static fn (array $block): array => [
                'title' => JobTexts::remapTitle($block['title']),
                'html' => JobTexts::blockHtml($block['value']),
            ], JobTexts::filterBlocks($detail['texts'], JobTexts::DETAIL)),
            'competences' => self::competenceTree($detail['competences']),
            'manager' => self::manager($job),
        ];
    }

    /** @param array<string, mixed> $job */
    public static function logo(array $job): ?string
    {
        if (! empty($job['Company']['LogoUrl'])) {
            return (string) $job['Company']['LogoUrl'];
        }
        if (! empty($job['Company']['Logo']['content'])) {
            return 'data:image/png;base64,' . preg_replace('/[^A-Za-z0-9+\/=]/', '', (string) $job['Company']['Logo']['content']);
        }

        return null;
    }

    public static function date(mixed $value): string
    {
        if (! is_string($value) || $value === '' || str_starts_with($value, '0000')) {
            return '';
        }

        return (string) mysql2date((string) get_option('date_format'), $value);
    }

    /** @param array<string, mixed> $job @return list<string> */
    private static function statusClasses(array $job, string $prefix): array
    {
        $classes = [];
        foreach (is_array($job['Statusses'] ?? null) ? $job['Statusses'] : [] as $status) {
            if (isset($status['jobstatus_id'])) {
                $classes[] = $prefix . (int) $status['jobstatus_id'];
            }
        }

        return $classes;
    }

    /**
     * Competentiegroepen in het overzicht (`emol_job_search_competence`): per gekozen groep de namen van de
     * competenties van de vacature, of "Geen".
     *
     * @param array<string, mixed> $job
     *
     * @return list<array{label: string, items: list<string>}>
     */
    private static function competenceSections(array $job): array
    {
        $sections = [];
        foreach (Options::array('emol_job_search_competence') as $wanted) {
            if (! is_array($wanted)) {
                continue;
            }
            $items = [];
            foreach (is_array($job['CompetenceTree'] ?? null) ? $job['CompetenceTree'] : [] as $competence) {
                if ((string) ($competence['id'] ?? '') !== (string) ($wanted['competence_id'] ?? '')) {
                    continue;
                }
                foreach (is_array($competence['children'] ?? null) ? $competence['children'] : [] as $child) {
                    $items[] = (string) ($child['name'] ?? '');
                }
            }
            $sections[] = ['label' => (string) ($wanted['label'] ?? ''), 'items' => $items];
        }

        return $sections;
    }

    /**
     * De competentieboom van een vacature zonder lege takken en zonder de uitgesloten namen
     * (`emol_job_competence_exclude`, één per regel). Zelfde regels als `emol_competences` in 7.x.
     *
     * @param list<array<string, mixed>> $competences
     *
     * @return list<array{name: string, level: int, children: list<array<string, mixed>>}>
     */
    public static function competenceTree(array $competences): array
    {
        $exclude = array_filter(array_map('trim', explode("\n", str_replace("\r", '', Options::string('emol_job_competence_exclude')))));

        $walk = static function (array $items) use (&$walk, $exclude): array {
            $result = [];
            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $name = trim((string) ($item['name'] ?? ''));
                if (in_array($name, $exclude, true)) {
                    continue;
                }
                $level = (int) ($item['level'] ?? 0);
                $children = $walk(is_array($item['children'] ?? null) ? $item['children'] : []);
                if ($children === [] && $level <= 1) {
                    continue;
                }
                $result[] = ['name' => $name, 'level' => $level, 'children' => $children];
            }

            return $result;
        };

        $first = $competences[0] ?? null;

        return $first === false || $first === null ? [] : $walk($competences);
    }

    /**
     * Contactblok van de manager, als dat aan staat (beheer › Vacatures › Contactpersonen). Naam, e-mail, telefoon en foto komen
     * uit EazyMatch (de manager van de vacature); per manager kan de beheerder ze in WordPress aanpassen.
     *
     * @param array<string, mixed> $job
     */
    private static function manager(array $job): ?array
    {
        if (! Options::bool('emol_view_manager_contact')) {
            return null;
        }
        $jobId = (int) ($job['id'] ?? 0);
        $core = Plugin::get(ApiCache::class)->tryRemember('job', 'getManagerContactPublished', [$jobId], null, HOUR_IN_SECONDS);
        $core = is_array($core) ? $core : [];
        $personId = (int) ($core['person_id'] ?? ($job['manager_id'] ?? 0));
        $managers = Options::array('emol_manager_settings');
        $own = is_array($managers[$personId] ?? null) ? $managers[$personId] : [];
        $pick = static fn (string $ownKey, string $coreKey): string => trim((string) ($own[$ownKey] ?? '')) !== '' ? trim((string) $own[$ownKey]) : (string) ($core[$coreKey] ?? '');

        $name = $pick('displayname', 'name');
        if ($name === '') {
            return null; // geen manager bekend (of een Core zonder deze methode en niets ingevuld)
        }
        $photo = trim((string) ($own['photo'] ?? ''));
        if ($photo === '' && ! empty($core['hasPicture'])) {
            $photo = rest_url('eazymatch/v1/manager-photo/' . $jobId);
        }

        return [
            'heading' => Options::string('emol_view_manager_heading'),
            'photo' => $photo,
            'name' => $name,
            'email' => $pick('email', 'email'),
            'phone' => $pick('phone', 'phone'),
            'text' => (string) ($own['text'] ?? ''),
        ];
    }
}
