<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Frontend;

use EazyMatch\WordPress\Accounts\AccountForms;
use EazyMatch\WordPress\Accounts\CandidateAccount;
use EazyMatch\WordPress\Accounts\CompanyAccount;
use EazyMatch\WordPress\Accounts\Login;
use EazyMatch\WordPress\Candidates\CandidatePages;
use EazyMatch\WordPress\Feeds\Feeds;
use EazyMatch\WordPress\Forms\Apply\ApplyForm;
use EazyMatch\WordPress\Forms\Company\CompanyForm;
use EazyMatch\WordPress\Http\Request;
use EazyMatch\WordPress\Http\Response;
use EazyMatch\WordPress\Jobs\JobPages;
use EazyMatch\WordPress\Pages\Pages;
use EazyMatch\WordPress\Plugin;
use EazyMatch\WordPress\Routing\Router;
use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Seo\SeoHooks;
use EazyMatch\WordPress\Settings\Options;
use EazyMatch\WordPress\Support\Str;

/** Koppelt de routes (EazyMatch-pagina's en de virtuele adressen van 7.x) aan de onderdelen. */
final class Routes
{
    public function register(): void
    {
        $router = Plugin::get(Router::class);

        $router->on('job', function (string $id): Response {
            if ($id === '') {
                return Response::redirect(Urls::jobSearch(), 302); // de vacaturepagina zonder vacature
            }
            $detail = Plugin::get(JobPages::class)->detail(Str::idFromSlug($id));
            Plugin::get(SeoHooks::class)->useJob($detail['job']);
            Plugin::get(Assets::class)->enqueue('job');
            $canonical = $detail['job'] !== null && Pages::uri('job') !== '' ? Urls::job($detail['job']) : '';

            return Response::page($detail['title'], $detail['html'], $detail['status'], canonical: $canonical);
        });

        $router->on('apply', function (string $id): Response {
            Plugin::get(Assets::class)->enqueue('apply');
            $form = Plugin::get(ApplyForm::class);
            $jobId = Str::idFromSlug($id);

            return Response::page($form->title($jobId), $form->render($jobId), 200, Plugin::session()->isLoggedIn());
        });

        // Op de eigen pagina: het formulier; het oude virtuele adres verwijst door naar waar het nu staat.
        $router->on('open_application', function () use ($router): Response {
            if (! $router->onPage()) {
                return Response::redirect(Urls::openApplication(), 301);
            }
            Plugin::get(Assets::class)->enqueue('apply');
            $form = Plugin::get(ApplyForm::class);

            return Response::page($form->title(0), $form->render(0), 200, Plugin::session()->isLoggedIn());
        });

        $router->on('submit_application', function (): Response {
            Plugin::get(Assets::class)->enqueue('apply');

            return Plugin::get(ApplyForm::class)->handle();
        });

        $router->on('search', function (string $query): Response {
            Plugin::get(Assets::class)->enqueue('jobpage');

            return Response::page(Options::string('emol_job_header') ?: eazymatch_terms(__('{Jobs}', 'wp-eazymatch')), Plugin::get(JobPages::class)->results($query));
        });

        $router->on('react', function (string $id): Response {
            Plugin::get(Assets::class)->enqueue('react');
            $form = Plugin::get(CompanyForm::class);
            if (Request::isPost() && (Request::has('EMOL_react') || Request::has('EMOL_apply'))) {
                return $form->handle((int) $id);
            }

            return Response::page($form->title((int) $id), $form->render((int) $id), 200, Plugin::session()->isLoggedIn());
        });

        $router->on('cv', function (string $id): Response {
            if ($id === '') {
                return Response::redirect(Urls::cvSearch(), 302);
            }
            Plugin::get(Assets::class)->enqueue('cv');
            $detail = Plugin::get(CandidatePages::class)->detail(Str::idFromSlug($id));

            return Response::page($detail['title'], $detail['html'], $detail['status'], Options::bool('emol_cv_secure'));
        });

        $router->on('cv_search', function (string $query): Response {
            Plugin::get(Assets::class)->enqueue('cv');

            return Response::page(Options::string('emol_cv_header') ?: __('Profiles', 'wp-eazymatch'), Plugin::get(CandidatePages::class)->results($query !== '' ? $query : 'all'), 200, Options::bool('emol_cv_secure'));
        });

        $router->on('account', function (string $action): Response {
            Plugin::get(Assets::class)->enqueue('account');

            return (new CandidateAccount(new Login(), new AccountForms()))->handle($action);
        });

        $router->on('company_account', function (string $action): Response {
            Plugin::get(Assets::class)->enqueue('account');

            return (new CompanyAccount(new Login()))->handle($action);
        });

        $router->on('feed', static fn (string $name): Response => Plugin::get(Feeds::class)->handle($name));
    }
}
