<?php
/**
 * Inlogformulier voor kandidaten en contactpersonen (ook gebruikt door de widget en het blok "Inloggen").
 *
 * @var string $action
 * @var string $error
 * @var string $username
 * @var string $redirect
 * @var string $id
 */

defined('ABSPATH') || exit;
?>
<div class="emol emol-login" id="<?php echo esc_attr($id); ?>">
	<?php if ($error !== '') : ?>
		<p class="emol-notice emol-notice--error" role="alert"><?php echo esc_html($error); ?></p>
	<?php endif; ?>
	<form class="emol-login__form" method="post" action="<?php echo esc_url($action); ?>">
		<input type="hidden" name="EMOL_LOGIN" value="EMOL_LOGIN" />
		<?php if ($redirect !== '') : ?>
			<input type="hidden" name="emol_redirect_url" value="<?php echo esc_url($redirect); ?>" />
		<?php endif; ?>
		<div class="emol-field">
			<label class="emol-field__label" for="<?php echo esc_attr($id . '-username'); ?>"><?php esc_html_e('Username', 'wp-eazymatch'); ?></label>
			<input class="emol-input emol-text-input" type="text" name="username" id="<?php echo esc_attr($id . '-username'); ?>" value="<?php echo esc_attr($username); ?>" autocomplete="username" required />
		</div>
		<div class="emol-field">
			<label class="emol-field__label" for="<?php echo esc_attr($id . '-password'); ?>"><?php esc_html_e('Password', 'wp-eazymatch'); ?></label>
			<input class="emol-input emol-text-input" type="password" name="password" id="<?php echo esc_attr($id . '-password'); ?>" autocomplete="current-password" required />
		</div>
		<div class="emol-submit-wrapper">
			<button type="submit" class="emol-button emol-button-login"><?php esc_html_e('Log in', 'wp-eazymatch'); ?></button>
		</div>
	</form>
</div>
