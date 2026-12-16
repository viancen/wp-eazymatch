<?php
/**
 * Inrichting: de EazyMatch-plugin maakt de pagina's aan en koppelt ze (EazyMatch > Installatie). Dit thema
 * wijst er alleen op als dat nog niet gedaan is, of als de plugin ontbreekt.
 *
 * @package EazyMatch_Recruitment
 */

defined( 'ABSPATH' ) || exit;

/**
 * Melding in het beheer.
 */
function emr_setup_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && false !== strpos( (string) $screen->id, 'emol-' ) ) {
		return; // op de schermen van de plugin zelf niet
	}

	if ( ! function_exists( 'eazymatch_page_url' ) ) {
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'Het thema EazyMatch Recruitment werkt met de EazyMatch-plugin. Installeer en activeer die plugin.', 'eazymatch-recruitment' )
		);
		return;
	}

	if ( class_exists( '\EazyMatch\WordPress\Pages\Pages' ) && \EazyMatch\WordPress\Pages\Pages::id( 'jobs' ) > 0 ) {
		return;
	}

	printf(
		'<div class="notice notice-info"><p>%s <a href="%s">%s</a></p></div>',
		esc_html__( 'Nog één stap: laat de EazyMatch-plugin de vacaturepagina\'s aanmaken.', 'eazymatch-recruitment' ),
		esc_url( admin_url( 'admin.php?page=emol-setup' ) ),
		esc_html__( 'Naar de installatie', 'eazymatch-recruitment' )
	);
}
add_action( 'admin_notices', 'emr_setup_notice' );
