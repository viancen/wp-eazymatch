<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Security;

/**
 * Controleert geüploade bestanden op echte inhoud (finfo, niet het type dat de browser opgeeft) en grootte,
 * en zet ze om naar het formaat dat Core verwacht: naam, type en base64-inhoud.
 */
final class Uploads
{
    public const DOCUMENT = 'document';
    public const IMAGE = 'image';

    /** @var array<string, array<string, string>> extensie => MIME-type per soort */
    private const TYPES = [
        self::DOCUMENT => [
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'odt' => 'application/vnd.oasis.opendocument.text',
            'rtf' => 'application/rtf',
            'txt' => 'text/plain',
        ],
        self::IMAGE => [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
        ],
    ];

    /** Kleine afwijkingen die finfo per platform geeft. */
    private const ALIASES = [
        'text/rtf' => 'application/rtf',
        'application/zip' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/x-zip-compressed' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/octet-stream' => '',
    ];

    public static function maxBytes(): int
    {
        /** Maximale grootte van een upload in bytes (standaard 10 MB of de serverlimiet als die lager is). */
        return (int) apply_filters('eazymatch_upload_max_bytes', min(10 * MB_IN_BYTES, wp_max_upload_size()));
    }

    public static function present(string $field): bool
    {
        return isset($_FILES[$field]['tmp_name']) && is_string($_FILES[$field]['tmp_name']) && $_FILES[$field]['tmp_name'] !== '' // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- alleen controle of er een bestand is
            && (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE; // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
    }

    /**
     * @return array{name: string, type: string, content: string}|string het document, of een foutmelding
     */
    public static function read(string $field, string $kind): array|string
    {
        $file = $_FILES[$field] ?? null; // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- naam via sanitize_file_name, inhoud via finfo gecontroleerd
        if (! is_array($file) || ! isset($file['tmp_name'], $file['name'])) {
            return __('The file could not be uploaded.', 'wp-eazymatch');
        }
        $error = (int) ($file['error'] ?? UPLOAD_ERR_OK);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || (int) $file['size'] > self::maxBytes()) {
            /* translators: %s: maximum file size, e.g. "10 MB" */
            return sprintf(__('The file is too large (maximum %s).', 'wp-eazymatch'), size_format(self::maxBytes()));
        }
        if ($error !== UPLOAD_ERR_OK || ! is_uploaded_file((string) $file['tmp_name'])) {
            return __('The file could not be uploaded.', 'wp-eazymatch');
        }

        $allowed = self::TYPES[$kind];
        $name = sanitize_file_name(wp_basename((string) $file['name']));
        $extension = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        $detected = (string) (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        $detected = array_key_exists($detected, self::ALIASES) ? self::ALIASES[$detected] : $detected;

        if (! isset($allowed[$extension]) || ($detected !== '' && ! in_array($detected, $allowed, true))) {
            /* translators: %s: list of allowed file extensions */
            return sprintf(__('This file type is not allowed. Allowed: %s.', 'wp-eazymatch'), implode(', ', array_unique(array_keys($allowed))));
        }

        $content = file_get_contents((string) $file['tmp_name']); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokaal tijdelijk uploadbestand
        if ($content === false) {
            return __('The file could not be uploaded.', 'wp-eazymatch');
        }

        return ['name' => $name, 'type' => $allowed[$extension], 'content' => base64_encode($content)];
    }

    /** `accept`-attribuut voor een bestandsveld. */
    public static function accept(string $kind): string
    {
        return implode(',', array_map(static fn (string $ext): string => '.' . $ext, array_keys(self::TYPES[$kind])));
    }
}
