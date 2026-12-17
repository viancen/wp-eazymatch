<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Jobs;

use EazyMatch\WordPress\Api\ApiException;
use EazyMatch\WordPress\Http\Request;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Seo\JobPostingSchema;
use EazyMatch\WordPress\Seo\Sharing;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\View\View;

/**
 * De vacatureonderdelen van de site: compacte lijst, zoekresultaten, zoekformulier en detailpagina.
 * Shortcodes, blokken, widgets en virtuele pagina's gebruiken allemaal deze klasse.
 */
final class JobPages
{
    /** Vacaturedetail per id, zodat titel, metabeschrijving en inhoud één keer opgehaald worden. @var array<int, array<string, mixed>> */
    private array $details = [];

    public function __construct(private readonly JobRepository $jobs)
    {
    }

    /**
     * [eazymatch view="jobs"]: `limit`, `competences`, `job-teaser-text`.
     *
     * @param array<string, mixed> $atts
     */
    public function compactList(array $atts): string
    {
        // Zoals 7.x: het attribuut, anders "aantal per pagina", anders 5. De waarde gaat ongewijzigd naar Core.
        if (isset($atts['limit']) && is_numeric($atts['limit']) && (int) $atts['limit'] > 0) {
            $limit = $atts['limit'];
        } elseif (Options::int('emol_job_amount_pp') > 0) {
            $limit = Options::get('emol_job_amount_pp');
        } else {
            $limit = 5;
        }

        $filter = JobFilter::default()->toCore();
        $competences = JobFilter::ids(array_filter(explode(',', (string) ($atts['competences'] ?? '')), 'is_numeric'));
        if ($competences !== []) {
            $filter['competence'] = $competences;
        }
        if (Options::array('emol_job_search_competence') !== []) {
            $filter['advanced_competences'] = true;
        }

        $jobs = array_slice($this->jobs->published($limit, $filter), 0, max(1, (int) $limit));

        return View::render('jobs/list', [
            'items' => $this->items($jobs, $atts),
            'empty' => Options::string('emol_job_no_result'),
        ]);
    }

    /**
     * [eazymatch view="jobpage"]: zoekresultaten voor het pad uit de URL, met paginering.
     *
     * @param array<string, mixed> $atts
     */
    public function results(string $path, array $atts = []): string
    {
        $query = SearchQuery::parse($path);
        $search = $query->toJobSearch(JobFilter::default(), Options::array('emol_job_search_competence') !== []);
        $perPage = JobRepository::perPage();
        $page = max(0, (int) Request::query('emol-page', '0'));

        try {
            $result = $this->jobs->search($search, $page * $perPage, $perPage);
        } catch (ApiException) {
            return View::render('jobs/results', [
                'items' => [], 'total' => 0, 'page' => 0, 'pages' => 0, 'base_url' => '', 'empty' => '',
                'error' => __('The vacancies cannot be loaded right now. Please try again later.', 'wp-eazymatch'),
            ]);
        }

        global $wp;
        $baseUrl = home_url(add_query_arg([], (string) ($wp->request ?? '')));

        return View::render('jobs/results', [
            'items' => $this->items($result['result'], $atts),
            'total' => $result['total'],
            'page' => $page,
            'pages' => (int) ceil($result['total'] / $perPage),
            'base_url' => Urls::trailing($baseUrl),
            'empty' => Options::string('emol_job_no_result'),
            'error' => null,
        ]);
    }

    /**
     * Detailpagina van een vacature.
     *
     * @return array{status: int, title: string, html: string, job: array<string, mixed>|null}
     */
    public function detail(int $id): array
    {
        if (isset($this->details[$id])) {
            return $this->details[$id];
        }

        $detail = $id > 0 ? $this->jobs->detail($id) : ['job' => null, 'texts' => [], 'competences' => []];
        if ($detail['job'] === null) {
            return $this->details[$id] = [
                'status' => 410,
                'title' => eazymatch_terms(__('{Job} not available', 'wp-eazymatch')),
                'html' => View::render('jobs/not-found', ['search_url' => Urls::jobSearch(), 'message' => Options::string('emol_job_offline')]),
                'job' => null,
            ];
        }

        $job = $detail['job'];
        $model = JobPresenter::detail($detail);

        return $this->details[$id] = [
            'status' => 200,
            'title' => (string) $job['name'],
            'html' => View::render('jobs/detail', [
                'job' => $model,
                'sharing' => Sharing::buttons((string) $job['name'], $model['url']),
                'schema' => JobPostingSchema::script($job),
            ]),
            'job' => $job,
        ];
    }

    /**
     * Zoekformulier ([eazymatch view="searchjobs"] en de zoekwidget).
     *
     * @param array{title?: string, button?: string, reset?: string} $settings
     */
    public function searchForm(array $settings, string $currentPath, string $idPrefix = 'emol'): string
    {
        $defaults = JobFilter::default()->toCore();
        $query = SearchQuery::parse($currentPath);
        $location = $query->criteria['location'] ?? [];

        return View::render('jobs/search-form', [
            'title' => (string) ($settings['title'] ?? ''),
            'button' => (string) ($settings['button'] ?? '') ?: __('Search', 'wp-eazymatch'),
            'reset' => (string) ($settings['reset'] ?? ''),
            'action' => Urls::jobSearch(),
            'base' => Urls::jobSearch(),
            'free' => $query->first('free'),
            'place' => (string) ($location[0] ?? ''),
            'range' => (int) ($location[1] ?? 0),
            'province' => $query->first('province'),
            'provinces' => $this->jobs->provinces($defaults),
            'groups' => self::competenceGroups($this->jobs->competenceTree($defaults)),
            'selected' => $query->competences(),
            'id' => $idPrefix,
        ]);
    }

    /** Het zoekpad van de huidige pagina (WordPress-pagina of virtuele zoek-URL). */
    public static function currentPath(): string
    {
        $path = (string) get_query_var('emol_query');
        if ($path === '' && (string) get_query_var('emolpage') !== '' && (string) get_query_var('emolpage') === Options::slug('emol_job_search_url')) {
            $path = (string) get_query_var('emolaction');
        }

        return $path;
    }

    /**
     * Competentiegroepen voor het zoekformulier: elk kind van de wortels wordt een keuzelijst, zoals
     * `emol_Level2Listboxes` in 7.x.
     *
     * @param list<array<string, mixed>> $tree
     *
     * @return list<array{id: int, name: string, options: list<array{id: int, name: string}>}>
     */
    public static function competenceGroups(array $tree): array
    {
        $groups = [];
        foreach ($tree as $root) {
            foreach (is_array($root['children'] ?? null) ? $root['children'] : [] as $group) {
                $options = [];
                foreach (is_array($group['children'] ?? null) ? $group['children'] : [] as $option) {
                    $options[] = ['id' => (int) ($option['id'] ?? 0), 'name' => (string) ($option['name'] ?? '')];
                }
                $groups[] = ['id' => (int) ($group['id'] ?? 0), 'name' => (string) ($group['name'] ?? ''), 'options' => $options];
            }
        }

        // Vacatures › Overzicht en zoeken › Zoekformulier: alleen deze groepen, in deze volgorde en met deze titel. In 7.x werd
        // deze instelling wel bewaard maar niet gebruikt; leeg = alle groepen (zoals 7.x).
        $chosen = array_filter(Options::array('emol_job_search_competence'), static fn ($row): bool => is_array($row) && (int) ($row['competence_id'] ?? 0) > 0);
        if ($chosen !== []) {
            $byId = array_column($groups, null, 'id');
            $groups = [];
            foreach ($chosen as $row) {
                $group = $byId[(int) $row['competence_id']] ?? null;
                if ($group !== null) {
                    $label = trim((string) ($row['label'] ?? ''));
                    $groups[] = ['name' => $label !== '' ? $label : $group['name']] + $group;
                }
            }
        }

        return $groups;
    }

    /**
     * @param list<array<string, mixed>> $jobs
     * @param array<string, mixed>       $atts
     *
     * @return list<array<string, mixed>>
     */
    private function items(array $jobs, array $atts): array
    {
        $teaserReference = JobTeaser::fromAtts($atts);
        $teasers = [];
        $blocks = [];
        if ($jobs !== [] && ($teaserReference !== '' || JobTexts::hasVisibleIn(JobTexts::LIST))) {
            $bundle = $this->jobs->textBundle($jobs);
            $teasers = JobTeaser::map($teaserReference, $bundle['definitions'], $bundle['texts']);
            $blocks = JobTexts::filterAll($bundle['texts'], JobTexts::LIST);
        }

        $items = [];
        foreach (array_values($jobs) as $index => $job) {
            $id = $job['id'] ?? 0;
            $items[] = JobPresenter::listItem($job, $index, $teasers[$id] ?? null, $blocks[$id] ?? []);
        }

        return $items;
    }
}
