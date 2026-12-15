<?php
/**
 * Een publiek formulier (sollicitatie, inschrijving bedrijf, reactie) met foutoverzicht, honeypot en ALTCHA.
 *
 * @var string                                  $form_id      id van 7.x: emol-apply-form of emol-react-form
 * @var string                                  $action
 * @var array<string, string>                   $hidden
 * @var list<\EazyMatch\WordPress\Forms\Field>  $fields
 * @var \EazyMatch\WordPress\Forms\FormState    $state
 * @var string                                  $submit
 * @var string                                  $intro        HTML boven het formulier
 * @var string|null                             $altcha_url   null = geen ALTCHA (ingelogde bezoeker)
 * @var bool                                    $back         knop "Terug"
 * @var string                                  $wrapper_id
 */

use EazyMatch\WordPress\View\View;

defined('ABSPATH') || exit;

$summary = [];
foreach ($state->errors as $name => $message) {
	$summary[$name] = $message;
}
?>
<div id="<?php echo esc_attr($wrapper_id); ?>" class="emol emol-form emol-form-div emol-form-table">
	<?php echo wp_kses_post($intro); ?>

	<?php if ($summary !== []) : ?>
		<div class="emol-error-summary" role="alert" tabindex="-1" data-emol-error-summary>
			<h2 class="emol-error-summary__title"><?php esc_html_e('Please check the following', 'wp-eazymatch'); ?></h2>
			<ul class="emol-error-summary__list">
				<?php foreach ($summary as $name => $message) : ?>
					<li>
						<?php if ($name === '_form') : ?>
							<?php echo esc_html($message); ?>
						<?php else : ?>
							<a href="#<?php echo esc_attr('emol-' . str_replace(['[', ']'], ['-', ''], $name)); ?>"><?php echo esc_html($message); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<form id="<?php echo esc_attr($form_id); ?>" class="emol-form__form" method="post" action="<?php echo esc_url($action); ?>" enctype="multipart/form-data" data-emol-form>
		<?php foreach ($hidden as $name => $value) : ?>
			<input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>" />
		<?php endforeach; ?>

		<?php // Honeypot: onzichtbaar voor mensen en hulpsoftware; een ingevuld veld betekent spam. ?>
		<div class="emol-hp" aria-hidden="true">
			<label for="<?php echo esc_attr($form_id . '-website'); ?>">Website</label>
			<input type="text" id="<?php echo esc_attr($form_id . '-website'); ?>" name="emol_website" value="" tabindex="-1" autocomplete="off" />
		</div>

		<p class="emol-form__required-note"><?php echo wp_kses_post(__('Fields marked with <span class="emol-required" aria-hidden="true">*</span> are required.', 'wp-eazymatch')); ?></p>

		<?php foreach ($fields as $field) : ?>
			<?php echo View::render('forms/field', ['field' => $field, 'state' => $state]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endforeach; ?>

		<?php if ($altcha_url !== null) : ?>
			<div class="emol-field emol-field--altcha emol-apply-row" id="emol-captcha-row">
				<altcha-widget class="emol-altcha" challengeurl="<?php echo esc_url($altcha_url); ?>" hidefooter strings="<?php echo esc_attr((string) wp_json_encode([
					'label' => __('I am not a robot', 'wp-eazymatch'),
					'verifying' => __('Verifying…', 'wp-eazymatch'),
					'verified' => __('Verified', 'wp-eazymatch'),
					'error' => __('Verification failed. Please try again.', 'wp-eazymatch'),
				])); ?>"></altcha-widget>
				<?php if ($state->error('altcha') !== null) : ?><p class="emol-field__error emol-error-label" id="emol-altcha-error"><?php echo esc_html((string) $state->error('altcha')); ?></p><?php endif; ?>
			</div>
		<?php endif; ?>

		<div class="emol-form__actions emol-apply-row" id="emol-submit-row">
			<button type="submit" class="emol-button emol-form-submit emol-button-submit" id="emol-apply-submit-button" data-emol-wait="<?php esc_attr_e('Please wait…', 'wp-eazymatch'); ?>"><?php echo esc_html($submit); ?></button>
			<?php if ($back) : ?>
				<button type="button" class="emol-button emol-button--secondary" id="emol-apply-back-button" data-emol-back><?php esc_html_e('Back', 'wp-eazymatch'); ?></button>
			<?php endif; ?>
		</div>
	</form>
</div>
