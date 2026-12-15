<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Support;

use DateTimeImmutable;
use DateTimeZone;
use Exception;

/** Tijden uit Core zijn Nederlandse tijd zonder tijdzone; voor feeds en JSON-LD gaan ze naar UTC. */
final class Dates
{
    public const CORE_TIMEZONE = 'Europe/Amsterdam';

    /** Formatteert een Core-tijd in UTC (`r`, `c`) of als datum. Leeg bij een lege of ongeldige waarde. */
    public static function format(string $format, mixed $value): string
    {
        if (! is_string($value) || $value === '' || str_starts_with($value, '0000')) {
            return '';
        }
        try {
            $date = new DateTimeImmutable($value, new DateTimeZone(self::CORE_TIMEZONE));
        } catch (Exception) {
            return '';
        }

        return $date->setTimezone(new DateTimeZone('UTC'))->format($format);
    }
}
