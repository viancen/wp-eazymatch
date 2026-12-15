<?php
/** @var \EazyMatch\WordPress\Accounts\Fields\InputField $field */

defined('ABSPATH') || exit;

$type = ['phonenumber' => 'tel'][$field->inputType()] ?? $field->inputType();
?>
<?php if ($field->label() !== '') : ?>
	<label class="emol-field__label" for="<?php echo esc_attr($field->id()); ?>"><?php echo esc_html($field->label()); ?><?php echo $field->required() ? ' <span class="emol-required" aria-hidden="true">*</span>' : ''; ?></label>
<?php endif; ?>
<input class="emol-input emol-account-input<?php echo $type === 'date' ? ' emol-input--date' : ''; ?>" type="<?php echo esc_attr($type); ?>" id="<?php echo esc_attr($field->id()); ?>" name="<?php echo esc_attr($field->name()); ?>" value="<?php echo $type === 'password' ? '' : esc_attr($field->displayValue()); ?>" <?php echo $field->required() ? 'required' : ''; ?> <?php echo $field->getConfig('invalid') ? 'aria-invalid="true"' : ''; ?> <?php echo $field->getConfig('autocomplete') ? 'autocomplete="' . esc_attr((string) $field->getConfig('autocomplete')) . '"' : ''; ?> <?php echo $field->label() === '' && $field->getConfig('placeholder') ? 'aria-label="' . esc_attr((string) $field->getConfig('placeholder')) . '"' : ''; ?> />
