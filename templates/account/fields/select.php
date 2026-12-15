<?php
/** @var \EazyMatch\WordPress\Accounts\Fields\SelectField $field */

defined('ABSPATH') || exit;
?>
<label class="emol-field__label" for="<?php echo esc_attr($field->id()); ?>"><?php echo esc_html($field->label()); ?><?php echo $field->required() ? ' <span class="emol-required" aria-hidden="true">*</span>' : ''; ?></label>
<select class="emol-select" id="<?php echo esc_attr($field->id()); ?>" name="<?php echo esc_attr($field->name()); ?>" <?php echo $field->required() ? 'required' : ''; ?>>
	<option value=""><?php esc_html_e('Choose…', 'wp-eazymatch'); ?></option>
	<?php foreach ($field->options() as $value => $label) : ?>
		<option value="<?php echo esc_attr((string) $value); ?>" <?php selected((string) $field->getValue(), (string) $value); ?>><?php echo esc_html($label); ?></option>
	<?php endforeach; ?>
</select>
