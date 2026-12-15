<?php
/** @var \EazyMatch\WordPress\Accounts\Fields\TextareaField $field */

defined('ABSPATH') || exit;
?>
<label class="emol-field__label" for="<?php echo esc_attr($field->id()); ?>"><?php echo esc_html($field->label()); ?></label>
<textarea class="emol-input emol-textarea" id="<?php echo esc_attr($field->id()); ?>" name="<?php echo esc_attr($field->name()); ?>" rows="4" <?php echo $field->required() ? 'required' : ''; ?>><?php echo esc_textarea((string) $field->getValue()); ?></textarea>
