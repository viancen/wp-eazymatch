<?php
/** @var \EazyMatch\WordPress\Accounts\Fields\FileField $field */

defined('ABSPATH') || exit;

$source = $field->pictureSource();
?>
<label class="emol-field__label" for="<?php echo esc_attr($field->id()); ?>"><?php echo esc_html($field->label()); ?></label>
<?php if ($source !== null) : ?>
	<img class="emol-account__picture" src="<?php echo esc_url($source, ['data']); ?>" alt="" />
<?php endif; ?>
<input class="emol-input emol-file" type="file" id="<?php echo esc_attr($field->id()); ?>" name="<?php echo esc_attr($field->name()); ?>" accept="<?php echo esc_attr($field->accept()); ?>" />
<?php if ($field->error() !== null) : ?>
	<p class="emol-field__error"><?php echo esc_html((string) $field->error()); ?></p>
<?php endif; ?>
