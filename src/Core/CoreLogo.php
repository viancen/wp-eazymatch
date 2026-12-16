<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Core;

use EazyMatch\WordPress\Plugin;

/**
 * Het bedrijfslogo uit EazyMatch (`licence.websiteLogo`) in de mediabibliotheek zetten en als logo van het
 * meegeleverde thema (en als organisatielogo voor Google for Jobs) gebruiken.
 */
final class CoreLogo
{
    public const ATTACHMENT_OPTION = 'emol_core_logo_id';

    /** Alleen als er nog geen logo is ingesteld. Geeft true als het logo is gezet. */
    public function importIfMissing(): bool
    {
        if ((int) get_option('emol_theme_logo_id') > 0 || (int) get_theme_mod('custom_logo') > 0) {
            return false;
        }
        $id = $this->import();
        if ($id <= 0) {
            return false;
        }
        update_option('emol_theme_logo_id', $id); // zet via Settings ook het themalogo

        return true;
    }

    /** Haal het logo op en zet het in de mediabibliotheek (één keer; daarna hetzelfde bestand). Geeft het id of 0. */
    public function import(bool $refresh = false): int
    {
        $existing = (int) get_option(self::ATTACHMENT_OPTION);
        if (! $refresh && $existing > 0 && get_post_type($existing) === 'attachment') {
            return $existing;
        }
        $company = Plugin::get(CompanyProfile::class)->company();
        if ($company === null || empty($company['hasLogo'])) {
            return 0;
        }
        $logo = Plugin::api()->tryCall('licence', 'websiteLogo', [(int) $company['id']]);
        $content = is_array($logo) ? base64_decode((string) ($logo['content'] ?? ''), true) : false;
        if ($content === false || $content === '') {
            return 0;
        }
        $mime = (string) ($logo['type'] ?? '');
        $extension = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp', 'image/svg+xml' => 'svg'][$mime] ?? '';
        if ($extension === '' || $extension === 'svg') {
            return 0; // svg alleen via de mediabibliotheek zelf (niet zonder controle uploaden)
        }

        $upload = wp_upload_bits(sanitize_file_name(sanitize_title((string) $company['name']) . '-logo.' . $extension), null, $content);
        if (! empty($upload['error'])) {
            return 0;
        }
        // Controleer de echte inhoud, niet alleen wat Core opgeeft.
        $check = wp_check_filetype_and_ext($upload['file'], basename($upload['file']));
        if (empty($check['type']) || ! str_starts_with((string) $check['type'], 'image/')) {
            wp_delete_file($upload['file']);

            return 0;
        }
        $id = wp_insert_attachment(['post_mime_type' => $check['type'], 'post_title' => (string) $company['name'], 'post_status' => 'inherit'], $upload['file']);
        if (! is_int($id) || $id <= 0) {
            return 0;
        }
        require_once ABSPATH . 'wp-admin/includes/image.php';
        wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $upload['file']));
        update_post_meta($id, '_wp_attachment_image_alt', (string) $company['name']);
        update_option(self::ATTACHMENT_OPTION, $id, false);

        return $id;
    }
}
