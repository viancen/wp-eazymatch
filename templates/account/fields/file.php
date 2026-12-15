<?php
/** @var \EazyMatch\WordPress\Accounts\Fields\FileField $field */

defined('ABSPATH') || exit;

$link = $field->downloadLink();
?>
<label class="emol-field__label" for="<?php echo esc_attr($field->id()); ?>"><?php echo esc_html($field->label()); ?></label>
<?php if ($link !== null) : ?>
	<p class="emol-field__current"><a href="<?php echo esc_url($link['url']); ?>"><?php echo esc_html($link['label']); ?></a></p>
<?php endif; ?>
<input class="emol-input emol-file" type="file" id="<?php echo esc_attr($field->id()); ?>" name="<?php echo esc_attr($field->name()); ?>" accept="<?php echo esc_attr($field->accept()); ?>" />
<?php if ($field->error() !== null) : ?>
	<p class="emol-field__error"><?php echo esc_html((string) $field->error()); ?></p>
<?php endif; ?>
