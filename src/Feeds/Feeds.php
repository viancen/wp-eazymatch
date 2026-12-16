<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Feeds;

use EazyMatch\WordPress\Api\Batch;
use EazyMatch\WordPress\Cache\ApiCache;
use EazyMatch\WordPress\Core\CompanyProfile;
use EazyMatch\WordPress\Http\Response;
use EazyMatch\WordPress\Jobs\JobFilter;
use EazyMatch\WordPress\Jobs\JobRepository;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Seo\Sharing;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\Support\Dates;
use EazyMatch\WordPress\Support\Str;

/**
 * Vacaturefeeds op /em-jobfeed/{naam}/: rss, rssfull, atom, sitemap, json, indeed, jooble en adzuna. Elk
 * staat aan of uit onder Connectiviteit. De opbouw is die van 7.x; de uitvoer is nu correct ge-escapet en
 * wordt een kwartier gecachet.
 *
 * Vervallen (keuze beheer, dec. 2026): trovit, simplyhired, uitzendbureau: die geven 410 Gone.
 */
final class Feeds
{
    private const TTL = 15 * MINUTE_IN_SECONDS;
    private const REMOVED = ['trovit', 'simplyhired', 'uitzendbureau'];

    public function handle(string $name): Response
    {
        $name = sanitize_key($name);
        if (in_array($name, self::REMOVED, true)) {
            return Response::raw('<?xml version="1.0" encoding="UTF-8"?><error>feed removed</error>', 'application/xml; charset=utf-8', 410);
        }
        // Zoals 7.x: een onbekende naam is de gewone RSS-feed.
        if (! isset(Sharing::FEEDS[$name])) {
            $name = 'rss';
        }
        if (! Sharing::feedEnabled($name)) {
            return Response::raw('<?xml version="1.0" encoding="UTF-8"?><disabled>feed disabled</disabled>', 'application/xml; charset=utf-8', 404);
        }

        $body = Plugin::get(ApiCache::class)->rememberValue('feed', [$name, Options::serviceUrl()], fn () => $this->build($name), self::TTL);
        $type = $name === 'json' ? 'application/json' : ($name === 'rss' || $name === 'rssfull' ? 'application/rss+xml' : ($name === 'atom' ? 'application/atom+xml' : 'application/xml'));

        return Response::raw((string) $body, $type . '; charset=utf-8', 200, ['X-Robots-Tag' => 'noindex', 'Cache-Control' => 'public, max-age=900']);
    }

    private function build(string $name): string
    {
        return match ($name) {
            'sitemap' => $this->sitemap(),
            'atom' => $this->atom(),
            'rssfull' => $this->fullRss(),
            'json' => $this->json(),
            'indeed' => $this->indeed(),
            'jooble' => $this->jooble(),
            'adzuna' => $this->adzuna(),
            default => $this->rss(),
        };
    }

    /** @return list<array<string, mixed>> */
    private function searchJobs(): array
    {
        return Plugin::get(JobRepository::class)->siteSearch(JobFilter::default()->toCore(), 0, 500);
    }

    /**
     * Volledige vacatures (`getPublishedId` + per id `getFullPublished`, `getCustomTexts`, `getCompetenceTree`).
     *
     * @return list<array{job: array<string, mixed>, texts: list<array<string, mixed>>, competences: list<mixed>}>
     */
    private function fullJobs(bool $competences = true): array
    {
        $ids = Plugin::api()->tryCall('job', 'getPublishedId', [], []);
        $batch = new Batch(Plugin::api());
        $indexes = [];
        foreach (is_array($ids) ? $ids : [] as $id) {
            $indexes[] = [
                $batch->add('job', 'getFullPublished', [$id]),
                $batch->add('job', 'getCustomTexts', [$id]),
                $competences ? $batch->add('job', 'getCompetenceTree', [$id]) : null,
            ];
        }
        $results = $batch->run();
        $jobs = [];
        foreach ($indexes as [$job, $texts, $tree]) {
            if (! is_array($results[$job] ?? null) || empty($results[$job]['id'])) {
                continue;
            }
            $jobs[] = [
                'job' => $results[$job],
                'texts' => is_array($results[$texts] ?? null) ? array_values($results[$texts]) : [],
                'competences' => $tree !== null && is_array($results[$tree] ?? null) ? $results[$tree] : [],
            ];
        }

        return $jobs;
    }

    private function sitemap(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($this->searchJobs() as $job) {
            $xml .= "  <url>\n    <loc>" . self::x(Urls::job($job)) . "</loc>\n"
                . '    <lastmod>' . self::date('Y-m-d', $job['datemodified'] ?? null) . "</lastmod>\n"
                . "    <changefreq>daily</changefreq>\n    <priority>0.7</priority>\n  </url>\n";
        }

        return $xml . '</urlset>' . "\n";
    }

    private function atom(): string
    {
        $title = strtoupper(Options::string('emol_instance'));
        $xml = '<?xml version="1.0" encoding="utf-8"?>' . "\n" . '<feed xmlns="http://www.w3.org/2005/Atom">' . "\n"
            . '  <title>' . self::x($title) . "</title>\n"
            . '  <subtitle>Jobs ' . self::x($title) . "</subtitle>\n"
            . '  <link href="' . self::x(Urls::feed('atom')) . "\" rel=\"self\" />\n"
            . '  <link href="' . self::x(home_url('/')) . "\" />\n"
            . '  <id>' . self::x(home_url('/')) . "</id>\n"
            . '  <updated>' . gmdate('c') . "</updated>\n"
            . '  <author><name>' . self::x($title) . "</name></author>\n";
        foreach ($this->searchJobs() as $job) {
            $url = Urls::job($job);
            $xml .= "  <entry>\n    <id>" . self::x($url) . "</id>\n"
                . '    <title>' . self::x((string) ($job['name'] ?? '')) . "</title>\n"
                . '    <updated>' . self::date('c', $job['datemodified'] ?? null) . "</updated>\n"
                . '    <link href="' . self::x($url) . "\" />\n"
                . '    <summary>' . self::cdata((string) ($job['description'] ?? '') ?: ' - ') . "</summary>\n  </entry>\n";
        }

        return $xml . '</feed>' . "\n";
    }

    private function rss(): string
    {
        $items = '';
        foreach ($this->searchJobs() as $job) {
            $url = Urls::job($job);
            $name = (string) ($job['name'] ?? '');
            $items .= "    <item>\n      <guid>" . self::x($url) . "</guid>\n"
                . '      <title>' . self::x($name) . "</title>\n"
                . '      <pubDate>' . self::date('r', $job['datemodified'] ?? null) . "</pubDate>\n"
                . '      <link>' . self::x($url) . "</link>\n"
                . '      <description>' . self::cdata(esc_html((string) ($job['description'] ?? '')) . '. <a href="' . esc_url($url) . '">' . esc_html($name) . '</a>') . "</description>\n    </item>\n";
        }

        return $this->rssChannel($items, true);
    }

    private function fullRss(): string
    {
        $items = '';
        foreach ($this->fullJobs() as $entry) {
            $job = $entry['job'];
            $url = Urls::job($job);
            $items .= "    <item>\n      <guid>" . self::x($url) . "</guid>\n"
                . '      <title>' . self::x((string) ($job['name'] ?? '')) . "</title>\n"
                . '      <pubDate>' . self::date('r', $job['datemodified'] ?? null) . "</pubDate>\n"
                . '      <link>' . self::x($url) . "</link>\n"
                . '      <region>' . self::x((string) ($job['Address']['Region']['name'] ?? '')) . "</region>\n"
                . '      <description>' . self::cdata(esc_html((string) ($job['description'] ?? ''))) . "</description>\n      <texts>\n";
            foreach ($entry['texts'] as $text) {
                $tag = self::tag((string) ($text['title'] ?? ''));
                $items .= '        <' . $tag . '>' . self::cdata(esc_html((string) ($text['value'] ?? ''))) . '</' . $tag . ">\n";
            }
            $items .= "      </texts>\n      <competences>\n";
            if (($entry['competences'][0] ?? null) !== false) {
                foreach ($entry['competences'] as $unit) {
                    if (! is_array($unit)) {
                        continue;
                    }
                    $items .= sprintf("        <competence id=\"%d\" level=\"%d\" lft=\"%d\" rgt=\"%d\">%s</competence>\n", (int) ($unit['id'] ?? 0), (int) ($unit['level'] ?? 0), (int) ($unit['lft'] ?? 0), (int) ($unit['rgt'] ?? 0), self::cdata(esc_html(trim((string) ($unit['name'] ?? '')))));
                }
            }
            $items .= "      </competences>\n    </item>\n";
        }

        return $this->rssChannel($items, false);
    }

    private function rssChannel(string $items, bool $selfLink): string
    {
        $instance = Options::string('emol_instance');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0"' . ($selfLink ? ' xmlns:atom="http://www.w3.org/2005/Atom"' : '') . ">\n  <channel>\n"
            . '    <title>' . self::x(strtoupper($instance)) . "</title>\n"
            . '    <link>' . self::x(home_url('/')) . "</link>\n";
        if ($selfLink) {
            $xml .= '    <atom:link href="' . self::x(Urls::feed('rss')) . "\" rel=\"self\" type=\"application/rss+xml\" />\n";
        }

        return $xml . '    <description>' . self::x('Jobfeed for ' . $instance) . "</description>\n"
            . '    <language>' . self::x(get_bloginfo('language')) . "</language>\n"
            . '    <pubDate>' . gmdate('r') . "</pubDate>\n" . $items . "  </channel>\n</rss>\n";
    }

    /** Indeed XML (één bron). */
    private function indeed(): string
    {
        $xml = '<?xml version="1.0" encoding="utf-8"?>' . "\n<source>\n"
            . '  <publisher>' . self::x(strtoupper(Options::string('emol_instance'))) . "</publisher>\n"
            . '  <publisherurl>' . self::x(home_url('/')) . "</publisherurl>\n"
            . '  <lastBuildDate>' . gmdate('D, d M Y H:i:s O') . "</lastBuildDate>\n";
        foreach ($this->fullJobs() as $entry) {
            $job = $entry['job'];
            $texts = self::sixTexts($entry['texts']);
            $xml .= "  <job>\n"
                . '    <title>' . self::cdata((string) ($job['name'] ?? '')) . "</title>\n"
                . '    <date>' . self::cdata(self::date('D, d M Y H:i:s O', $job['created'] ?? null)) . "</date>\n"
                . '    <referencenumber>' . self::cdata((string) ($job['id'] ?? '')) . "</referencenumber>\n"
                . '    <url>' . self::cdata(Urls::job($job)) . "</url>\n"
                . '    <company>' . self::cdata(self::companyName()) . "</company>\n"
                . (! empty($job['Address']['city']) ? '    <city>' . self::cdata((string) $job['Address']['city']) . "</city>\n" : '')
                . '    <country>' . self::cdata(Plugin::get(CompanyProfile::class)->address()['country']) . "</country>\n"
                . (! empty($job['Address']['zipcode']) ? '    <postalcode>' . self::cdata((string) $job['Address']['zipcode']) . "</postalcode>\n" : '')
                . '    <description>' . self::cdata($texts[0]) . "</description>\n"
                . '    <salary>' . self::cdata($texts[5]) . "</salary>\n"
                . '    <education>' . self::cdata($texts[4]) . "</education>\n"
                . '    <jobtype>' . self::cdata((string) ($job['Valuestatusses'][0]['Valuestatus']['name'] ?? '')) . "</jobtype>\n"
                . '    <category>' . self::cdata((string) ($job['Statusses'][0]['Jobstatus']['name'] ?? '')) . "</category>\n"
                . '    <experience>' . self::cdata($texts[1]) . "</experience>\n  </job>\n";
        }

        return $xml . "</source>\n";
    }

    private function jooble(): string
    {
        $xml = '<?xml version="1.0" encoding="utf-8"?>' . "\n<jobs>\n";
        foreach ($this->fullJobs() as $entry) {
            $job = $entry['job'];
            $xml .= '  <job id="' . (int) $job['id'] . "\">\n"
                . '    <link>' . self::cdata(Urls::job($job)) . "</link>\n"
                . '    <name>' . self::cdata((string) ($job['name'] ?? '')) . "</name>\n"
                . '    <region>' . (! empty($job['Address']['city']) ? self::cdata((string) $job['Address']['city']) : '') . "</region>\n"
                . '    <description>' . self::cdata(trim(implode('. ', self::sixTexts($entry['texts'])), '. -')) . "</description>\n"
                . '    <pubdate>' . self::date('d.m.Y', $job['created'] ?? null) . "</pubdate>\n"
                . '    <expire>' . self::date('d.m.Y', $job['enddate'] ?? null) . "</expire>\n"
                . '    <updated>' . self::date('d.m.Y', $job['datemodified'] ?? null) . "</updated>\n  </job>\n";
        }

        return $xml . "</jobs>\n";
    }

    private function adzuna(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" ?>' . "\n<jobs>\n";
        foreach ($this->fullJobs(false) as $entry) {
            $job = $entry['job'];
            $xml .= "  <job>\n"
                . '    <title>' . self::cdata((string) ($job['name'] ?? '')) . "</title>\n"
                . '    <id>' . (int) $job['id'] . "</id>\n"
                . '    <description>' . self::cdata(trim(implode('. ', self::sixTexts($entry['texts'])), '. -')) . "</description>\n"
                . '    <url>' . self::cdata(Urls::job($job)) . "</url>\n"
                . '    <location>' . (! empty($job['Address']['city']) ? self::cdata((string) $job['Address']['city']) : '') . "</location>\n"
                . '    <postcode>' . self::x((string) ($job['Address']['zipcode'] ?? '')) . "</postcode>\n"
                . '    <company>' . self::cdata(get_bloginfo('name')) . "</company>\n"
                . '    <date>' . self::date('Y-m-d', $job['created'] ?? null) . "</date>\n  </job>\n";
        }

        return $xml . "</jobs>\n";
    }

    private function json(): string
    {
        $items = [];
        foreach ($this->fullJobs() as $entry) {
            $job = $entry['job'];
            $description = '';
            foreach ($entry['texts'] as $text) {
                $description .= ($text['value'] ?? '') . PHP_EOL . PHP_EOL;
            }
            if ($description === '') {
                continue;
            }
            $items[] = [
                '@context' => 'http://schema.org',
                '@type' => 'JobPosting',
                'identifier' => $job['id'],
                'datePosted' => $job['startpublished'] ?? null,
                'title' => $job['name'] ?? '',
                'description' => $description,
                'employmentType' => (string) ($job['Statusses'][0]['Jobstatus']['name'] ?? ''),
                'hiringOrganization' => get_bloginfo('name'),
                'jobLocation' => [
                    '@type' => 'Place',
                    'address' => [
                        '@type' => 'PostalAddress',
                        'addressLocality' => (string) ($job['Address']['city'] ?? ''),
                        'postalCode' => (string) ($job['Address']['zipcode'] ?? ''),
                        'addressCountry' => Plugin::get(CompanyProfile::class)->address()['country'],
                    ],
                ],
                'salaryCurrency' => 'EUR',
                'validThrough' => $job['endpublished'] ?? null,
                'url' => Urls::job($job),
            ];
        }

        return (string) wp_json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * De eerste zes tekstblokken (omschrijving, ervaring, kennis, contract, opleiding, salaris), anders "-".
     *
     * @param list<array<string, mixed>> $texts
     *
     * @return array<int, string>
     */
    private static function sixTexts(array $texts): array
    {
        $output = array_fill(0, 6, '-');
        foreach (array_values($texts) as $index => $text) {
            $output[$index] = (string) ($text['value'] ?? '');
        }

        return $output;
    }

    private static function x(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Bedrijfsnaam voor de feeds: uit EazyMatch, anders de instantienaam (zoals 7.x). */
    private static function companyName(): string
    {
        return Plugin::get(CompanyProfile::class)->name() ?: ucfirst(Options::string('emol_instance'));
    }

    private static function cdata(string $value): string
    {
        return '<![CDATA[' . str_replace(']]>', ']]]]><![CDATA[>', $value) . ']]>';
    }

    /** Geldige XML-elementnaam uit een titel. */
    private static function tag(string $title): string
    {
        $slug = Str::slug($title);

        return $slug === '' || ! preg_match('/^[a-z_]/', $slug) ? 'text-' . $slug : $slug;
    }

    private static function date(string $format, mixed $value): string
    {
        return Dates::format($format, $value);
    }
}
