<?php
/** @var \EazyMatch\WordPress\Accounts\Fields\InputField $field */

defined('ABSPATH') || exit;
?>
<input type="hidden" id="<?php echo esc_attr($field->id()); ?>" name="<?php echo esc_attr($field->name()); ?>" value="<?php echo esc_attr((string) $field->getValue()); ?>" />
