<?php
/** @var \EazyMatch\WordPress\Accounts\Fields\CompositeField $field */

defined('ABSPATH') || exit;
?>
<fieldset class="emol-fieldset">
	<legend class="emol-field__label"><?php echo esc_html($field->label()); ?></legend>
	<div class="emol-fieldset__fields">
		<?php foreach ($field->parts() as $key => $part) : ?>
			<div class="emol-field emol-field--<?php echo esc_attr($key); ?>">
				<?php echo $part->render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		<?php endforeach; ?>
	</div>
</fieldset>
