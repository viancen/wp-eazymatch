=== EazyMatch ===
Contributors: eazymatch
Tags: eazymatch, recruitment, jobs, vacatures, job board
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 8.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Vacancies, applications, company registrations, candidate profiles and accounts from EazyMatch on your WordPress site.

== Description ==

Shows the published vacancies from your EazyMatch environment, with search, detail pages, applications, open applications, company registrations, anonymised candidate profiles and accounts for candidates and companies. Available as blocks, shortcodes and widgets.

See DOCUMENTATIE.md (Dutch) for installation and configuration.

== Changelog ==

= 8.0.0 =
* Complete rebuild on the new (Laravel) EazyMatch Core, with the same RPC contract: every shortcode, attribute, setting, URL, feed and form field keeps working. Applications and registrations send exactly the same data as 7.x.
* Blocks for every view and widget, with a live preview in the editor and support for block themes.
* New admin in React (WordPress components): six menu items with tabs (Overview, Vacancies, Forms, Candidates, Website, Settings) and every setting of 7.x; old admin links redirect to the new screen and tab.
* Factory settings: new installations start with a configuration that suits most recruitment websites; reset it per part (forms, overview, vacancy page, feeds …) with one-click undo, and export or import all settings as JSON.
* Setup assistant after activation: connection (tested, required before anything else), pages, theme. Without a working connection the other screens are locked.
* Every function is a real WordPress page with the "EazyMatch page" block: create all missing pages with one click or pick existing pages from a list. Old virtual addresses redirect (301) to the pages.
* The EazyMatch Recruitment theme is installed and activated from the plugin with one click (main menu, logo and home page only when missing) and updated together with the plugin unless its files were changed.
* Company details, logo, manager name/email/phone/photo and the privacy contact come from EazyMatch; the WordPress fields are overrides. The language follows WordPress.
* Front end without jQuery: design tokens in a CSS cascade layer (the theme always wins), five presets (Native follows theme.json), accessible forms (WCAG 2.2 AA) with an error summary.
* Security: TLS verification, ALTCHA plus honeypot, file type checks on content, login rate limiting, no PHP sessions (anonymous pages can be cached), the API secret is never sent back to the browser.
* Google for Jobs (JSON-LD), 410 for removed vacancies, API cache (never personal data).
* Translations via gettext (Dutch included); terms from EazyMatch (for example "assignment" instead of "vacancy").
* Updates via GitHub (Update URI).
* Removed: jQuery UI forms (moved to Native), the LinkedIn widget and button, the SimplyHired, Trovit, tinyurl and uitzendbureau.nl feeds (now 410), the SOAP proxy.
* Requires PHP 8.2 and WordPress 6.6.

= 7.0.2 =
* Optional form appearance: keep jQuery UI, or switch to Native, Atelier, Harbor, Quartz or Signal.
* Vanilla JS form validation and submit handling for apply and react forms.

= 7.0.1 =
* Consistent, restyled admin screens for all EazyMatch menu items.
* Added a bundled "EazyMatch Recruitment" theme, downloadable from the overview screen.

= 6.3.0 =
* Compatible with WordPress 7.1 and PHP 7.4 through 8.5.
* Preserves existing shortcodes, settings, widgets, feeds, and legacy URLs.
