<?php
/**
 * Tabel met regels. Nieuwe regels komen uit het <template> (script vervangt "templateid" door een uniek
 * nummer); zonder script is er altijd één lege regel.
 *
 * @var \EazyMatch\WordPress\Accounts\Fields\GridField $field
 */

defined('ABSPATH') || exit;

$row = static function (array $columns) use ($field): void {
	echo '<div class="emol_grid_row" role="group">';
	foreach ($columns as $name => $column) {
		if ($column instanceof \EazyMatch\WordPress\Accounts\Fields\InputField && $column->inputType() === 'hidden') {
			echo $column->render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			continue;
		}
		echo '<div class="emol-field emol_grid_col emol_grid_col_' . esc_attr((string) $name) . '">' . $column->render() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '<div class="emol_grid_row_nav"><button type="button" class="emol-button emol-button--secondary button-grid-remove" data-emol-grid-remove>' . esc_html__('Remove', 'wp-eazymatch') . '</button></div>';
	echo '</div>';
};
?>
<fieldset class="emol-fieldset emol_grid emol_grid_<?php echo esc_attr($field->id()); ?>" data-emol-grid>
	<legend class="emol-field__label"><?php echo esc_html($field->label()); ?></legend>
	<template class="emol_grid_template"><?php $row($field->templateRow()); ?></template>
	<div class="emol_grid_rows">
		<?php foreach ($field->rows() as $columns) : ?>
			<?php $row($columns); ?>
		<?php endforeach; ?>
		<?php $row($field->emptyRow()); ?>
	</div>
	<div class="emol_grid_nav"><button type="button" class="emol-button emol-button--secondary button-grid-add" data-emol-grid-add><?php esc_html_e('+ Add line', 'wp-eazymatch'); ?></button></div>
</fieldset>
