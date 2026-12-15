<?php
/**
 * De cv-database is alleen voor ingelogde contactpersonen.
 *
 * @var string $url
 * @var string $message
 */

defined('ABSPATH') || exit;
?>
<div id="emol-error-no-access-cv-database" class="emol emol-notice emol-notice--info">
	<p><a href="<?php echo esc_url($url); ?>"><?php echo wp_kses_post($message); ?></a></p>
</div>
