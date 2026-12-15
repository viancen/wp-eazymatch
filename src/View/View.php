<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\View;

/**
 * PHP-templates uit `templates/`. Een thema kan elk template overschrijven door een bestand met dezelfde
 * naam in `{thema}/eazymatch/` te zetten, bijvoorbeeld `eazymatch/jobs/item.php`.
 *
 * Templates krijgen hun gegevens als variabelen en escapen zelf bij de uitvoer.
 */
final class View
{
    public static function render(string $template, array $data = []): string
    {
        $file = self::locate($template);
        if ($file === null) {
            return '';
        }

        ob_start();
        (static function (string $__file, array $__data): void {
            extract($__data, EXTR_SKIP);
            include $__file;
        })($file, $data);

        return (string) ob_get_clean();
    }

    public static function locate(string $template): ?string
    {
        $template = ltrim(str_replace('..', '', $template), '/');
        if (! str_ends_with($template, '.php')) {
            $template .= '.php';
        }

        $themed = locate_template(['eazymatch/' . $template]);
        /** Filtert het pad van een EazyMatch-template. */
        $file = (string) apply_filters('eazymatch_template', $themed !== '' ? $themed : EMOL_DIR . '/templates/' . $template, $template);

        return is_readable($file) ? $file : null;
    }

    /** `class`-attribuut uit een lijst; lege waarden vallen weg. @param list<string|null|false> $classes */
    public static function classes(array $classes): string
    {
        return esc_attr(implode(' ', array_filter(array_map('strval', array_filter($classes)))));
    }

    /**
     * HTML uit Core (vacatureteksten, profielen) veilig maken: alleen opmaak die in een bericht mag.
     */
    public static function html(string $html): string
    {
        return wp_kses_post($html);
    }
}
