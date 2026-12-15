<?php
/**
 * Profiel van de ingelogde kandidaat: tabbladen per accountformulier.
 *
 * @var \EazyMatch\WordPress\Accounts\CandidateProfileForm $form
 * @var list<array{id: int, label: string, url: string, current: bool}> $tabs
 * @var string $action
 * @var string $token
 * @var bool   $saved
 * @var string $error
 * @var string $logout_url
 */

defined('ABSPATH') || exit;
?>
<div class="emol emol-account">
	<?php if (count($tabs) > 1) : ?>
		<nav class="emol-account__tabs" aria-label="<?php esc_attr_e('Profile sections', 'wp-eazymatch'); ?>">
			<ul id="emol-applicant-account-menu">
				<?php foreach ($tabs as $tab) : ?>
					<li><a href="<?php echo esc_url($tab['url']); ?>" <?php echo $tab['current'] ? 'aria-current="page" class="is-current"' : ''; ?>><?php echo esc_html($tab['label']); ?></a></li>
				<?php endforeach; ?>
				<li><a href="<?php echo esc_url($logout_url); ?>"><?php esc_html_e('Log out', 'wp-eazymatch'); ?></a></li>
			</ul>
		</nav>
	<?php endif; ?>

	<?php if ($saved) : ?>
		<p class="emol-notice emol-notice--success" role="status"><?php esc_html_e('Your changes have been saved.', 'wp-eazymatch'); ?></p>
	<?php endif; ?>
	<?php if ($error !== '') : ?>
		<p class="emol-notice emol-notice--error" role="alert"><?php echo esc_html($error); ?></p>
	<?php endif; ?>

	<form class="emol-account__form" method="post" action="<?php echo esc_url($action); ?>" <?php echo $form->hasFiles() ? 'enctype="multipart/form-data"' : ''; ?> data-emol-account>
		<input type="hidden" name="emol_token" value="<?php echo esc_attr($token); ?>" />
		<div class="emol_form_rows">
			<?php foreach ($form->getFields() as $field) : ?>
				<?php $invalid = (bool) $field->getConfig('invalid', false); ?>
				<div class="emol-field emol_form_row emol_form_row_<?php echo esc_attr($field->id()); ?><?php echo $invalid ? ' emol-field--error' : ''; ?>">
					<?php echo $field->render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates escapen zelf ?>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="emol-submit-button-wrapper">
			<button type="submit" class="emol-button emol-account-button"><?php esc_html_e('Save changes', 'wp-eazymatch'); ?></button>
		</div>
	</form>
</div>
