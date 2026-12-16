<?php

declare(strict_types=1);

namespace EazyMatch\WordPress;

use EazyMatch\WordPress\Api\Client;
use EazyMatch\WordPress\Api\Transport;
use EazyMatch\WordPress\Cache\ApiCache;
use EazyMatch\WordPress\I18n\Locale;
use EazyMatch\WordPress\I18n\Terms;
use EazyMatch\WordPress\Routing\Router;
use EazyMatch\WordPress\Routing\VirtualPage;
use EazyMatch\WordPress\Session\VisitorSession;

/**
 * Start van de plugin: maakt de diensten (eenmalig per request) en registreert de onderdelen.
 */
final class Plugin
{
    private static ?self $instance = null;

    /** @var array<string, object> */
    private array $services = [];

    private function __construct(public readonly string $file)
    {
    }

    public static function boot(string $file): void
    {
        if (self::$instance !== null) {
            return;
        }
        self::$instance = new self($file);
        require_once __DIR__ . '/functions.php';
        require_once __DIR__ . '/Compat/legacy.php';
        self::$instance->register();
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            throw new \LogicException('EazyMatch is not booted');
        }

        return self::$instance;
    }

    /**
     * Een dienst, eenmalig aangemaakt.
     *
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    public static function get(string $class): object
    {
        $self = self::instance();
        if (! isset($self->services[$class])) {
            $self->services[$class] = $self->make($class);
        }

        /** @var T */
        return $self->services[$class];
    }

    public static function api(): Client
    {
        return self::get(Client::class);
    }

    public static function terms(): Terms
    {
        return self::get(Terms::class);
    }

    public static function session(): VisitorSession
    {
        return self::get(VisitorSession::class);
    }

    public static function activate(): void
    {
        Upgrade::run();
        delete_option('emol_rewrite_signature');
        // Nieuwe site (nog geen verbinding): na het activeren naar de installatie.
        if (! get_option('emol_connection_ok')) {
            update_option('emol_setup_redirect', 1, false);
        }
    }

    public static function deactivate(): void
    {
        Cron::clear();
        flush_rewrite_rules(false);
    }

    private function register(): void
    {
        add_action('init', function (): void {
            self::get(Locale::class)->load($this->file);
            Compat\LegacyConstants::define();
        }, 1);
        add_action('init', [Upgrade::class, 'maybeRun'], 5);
        Cron::register();

        self::get(Router::class)->register();
        self::get(Pages\PageContent::class)->register();
        self::get(Frontend\Routes::class)->register();
        self::get(Frontend\Shortcodes::class)->register();
        self::get(Frontend\Assets::class)->register();
        self::get(Frontend\SearchRedirect::class)->register();
        self::get(Seo\SeoHooks::class)->register();
        self::get(Security\Altcha::class)->register();
        self::get(Widgets\Widgets::class)->register();
        self::get(Blocks\Blocks::class)->register();
        self::get(Update\GitHubUpdater::class)->register();

        self::get(Admin\Settings::class)->register();
        self::get(Theme\ThemeInstaller::class)->register();
        if (is_admin()) {
            self::get(Admin\Admin::class)->register();
        }
        add_action('rest_api_init', fn () => self::get(Admin\RestController::class)->routes());
    }

    private function make(string $class): object
    {
        return match ($class) {
            Transport::class => new Transport(),
            VisitorSession::class => new VisitorSession(),
            Client::class => new Client(self::get(Transport::class), self::get(VisitorSession::class)),
            ApiCache::class => new ApiCache(self::get(Client::class)),
            Locale::class => new Locale(),
            Terms::class => new Terms(self::get(ApiCache::class), self::get(Locale::class)),
            VirtualPage::class => new VirtualPage(),
            Router::class => new Router(self::get(VirtualPage::class), self::get(Pages\PageContent::class)),
            Jobs\JobRepository::class => new Jobs\JobRepository(self::get(Client::class), self::get(ApiCache::class)),
            Jobs\JobPages::class => new Jobs\JobPages(self::get(Jobs\JobRepository::class)),
            Candidates\CandidateRepository::class => new Candidates\CandidateRepository(self::get(Client::class), self::get(ApiCache::class)),
            Candidates\CandidatePages::class => new Candidates\CandidatePages(self::get(Candidates\CandidateRepository::class), self::get(VisitorSession::class)),
            Lists\Lists::class => new Lists\Lists(self::get(ApiCache::class)),
            Core\CompanyProfile::class => new Core\CompanyProfile(self::get(ApiCache::class)),
            Forms\Apply\ApplyFields::class => new Forms\Apply\ApplyFields(self::get(Lists\Lists::class)),
            default => new $class(),
        };
    }
}
