<?php

declare(strict_types=1);

namespace EazyMatch\WordPress;

/**
 * PSR-4-autoloader voor installaties zonder Composer. De plugin heeft geen runtime-afhankelijkheden,
 * dus `vendor/` hoeft niet mee in de zip; Composer is alleen nodig voor de ontwikkeltools.
 */
final class Autoloader
{
    private const PREFIX = __NAMESPACE__ . '\\';

    public static function register(string $directory): void
    {
        spl_autoload_register(static function (string $class) use ($directory): void {
            if (! str_starts_with($class, self::PREFIX)) {
                return;
            }
            $relative = str_replace('\\', '/', substr($class, strlen(self::PREFIX)));
            $file = $directory . '/' . $relative . '.php';
            if (is_readable($file)) {
                require $file;
            }
        });
    }
}
