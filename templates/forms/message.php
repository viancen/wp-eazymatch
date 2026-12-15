<?php
/**
 * Melding na het verzenden van een formulier.
 *
 * @var string $type    success|error|info
 * @var string $message HTML uit het beheer of een vaste tekst
 */

defined('ABSPATH') || exit;
?>
<div class="emol emol-notice emol-notice--<?php echo esc_attr($type); ?>" role="<?php echo $type === 'error' ? 'alert' : 'status'; ?>" id="<?php echo $type === 'success' ? 'emol-success-row' : 'emol-error-row'; ?>">
	<?php echo wp_kses_post(wpautop($message)); ?>
</div>
