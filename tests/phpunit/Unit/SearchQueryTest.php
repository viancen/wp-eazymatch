<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Tests\Unit;

use EazyMatch\WordPress\Jobs\SearchQuery;
use EazyMatch\WordPress\Support\Str;
use WP_UnitTestCase;

final class SearchQueryTest extends WP_UnitTestCase
{
    public function test_builds_the_same_paths_as_7x(): void
    {
        self::assertSame('all', SearchQuery::build('', '', 0, '', []));
        self::assertSame('free,zorg', SearchQuery::build('zorg', '', 0, '', []));
        self::assertSame('free,zorg%20%20avond%20dienst', SearchQuery::build('zorg, avond/dienst', '', 0, '', []));
        self::assertSame('location,Utrecht,50', SearchQuery::build('', 'Utrecht', 0, '', []));
        self::assertSame('free,php,location,1234AB,10,province,3,competence,4,7', SearchQuery::build('php', '1234AB', 10, '3', ['4', 'x', '7', '0']));
    }

    public function test_parses_a_path_back(): void
    {
        $query = SearchQuery::parse('free,php,location,Utrecht,25,competence,4,7');

        self::assertSame('php', $query->first('free'));
        self::assertSame([4, 7], $query->competences());
    }

    public function test_slugs_and_ids(): void
    {
        self::assertSame('wondverpleegkundige-arnhem', Str::slug('Wondverpleegkundige (Arnhem)'));
        self::assertSame(6, Str::idFromSlug('wondverpleegkundige-6'));
        self::assertSame(6, Str::idFromSlug('6'));
        self::assertSame(0, Str::idFromSlug('bestaat-niet'));
    }
}
