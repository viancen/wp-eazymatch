<?php
/**
 * Eén formulierveld met label, hulptekst en foutmelding (WCAG: label gekoppeld, fout via
 * aria-describedby, verplicht via `required` én zichtbaar sterretje).
 *
 * @var \EazyMatch\WordPress\Forms\Field     $field
 * @var \EazyMatch\WordPress\Forms\FormState $state
 */

use EazyMatch\WordPress\View\View;

defined('ABSPATH') || exit;

$id = $field->id();
$error = $state->error($field->name);
$describedBy = array_filter([$field->help !== '' ? $id . '-help' : null, $error !== null ? $id . '-error' : null]);
$common = static function (array $extra = []) use ($field, $id, $error, $describedBy): string {
	$attributes = array_merge([
		'id' => $id,
		'name' => $field->name,
		'aria-describedby' => $describedBy !== [] ? implode(' ', $describedBy) : null,
		'aria-invalid' => $error !== null ? 'true' : null,
		'required' => $field->required ? 'required' : null,
		'placeholder' => $field->placeholder !== '' ? $field->placeholder : null,
	], $field->attributes, $extra);
	$html = '';
	foreach ($attributes as $name => $value) {
		if ($value !== null && $value !== false) {
			$html .= ' ' . esc_attr((string) $name) . '="' . esc_attr((string) $value) . '"';
		}
	}

	return $html;
};
$requiredMark = $field->required ? ' <span class="emol-required emol-required-asterix" aria-hidden="true">*</span>' : '';
$value = $state->value($field->name);
$rowClasses = ['emol-field', 'emol-field--' . $field->type, 'emol-apply-row', $field->width !== '' ? 'emol-field--' . $field->width : null, $error !== null ? 'emol-field--error' : null];
?>
<?php if ($field->type === 'group') : ?>
	<fieldset class="<?php echo View::classes(['emol-fieldset', 'emol-apply-row']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- View::classes() en esc_attr() escapen zelf ?>" <?php echo $field->row !== '' ? 'id="' . esc_attr($field->row) . '"' : ''; ?>>
		<legend class="emol-field__label emol-label-wrapper"><?php echo esc_html($field->label); ?></legend>
		<div class="emol-fieldset__fields emol-input-wrapper">
			<?php foreach ($field->children as $child) : ?>
				<?php echo View::render('forms/field', ['field' => $child, 'state' => $state]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endforeach; ?>
		</div>
	</fieldset>
<?php elseif ($field->type === 'display') : ?>
	<div class="<?php echo View::classes(['emol-field', 'emol-field--display', 'emol-label-row']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- View::classes() en esc_attr() escapen zelf ?>" <?php echo $field->row !== '' ? 'id="' . esc_attr($field->row) . '"' : ''; ?>>
		<?php if ($field->label !== '') : ?><span class="emol-field__label emol-label-wrapper"><?php echo esc_html($field->label); ?></span><?php endif; ?>
		<div class="emol-field__control emol-input-wrapper"><?php echo wp_kses_post($field->html); ?></div>
	</div>
<?php elseif (in_array($field->type, ['radios', 'checkboxes', 'date'], true)) : ?>
	<fieldset class="<?php echo View::classes(array_merge($rowClasses, ['emol-fieldset'])); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- View::classes() en esc_attr() escapen zelf ?>" <?php echo $field->row !== '' ? 'id="' . esc_attr($field->row) . '"' : ''; ?> <?php echo $describedBy !== [] ? 'aria-describedby="' . esc_attr(implode(' ', $describedBy)) . '"' : ''; ?>>
		<legend class="emol-field__label emol-label-wrapper"><?php echo esc_html($field->label); ?><?php echo $requiredMark; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></legend>
		<?php if ($field->help !== '') : ?><p class="emol-field__help" id="<?php echo esc_attr($id . '-help'); ?>"><?php echo esc_html($field->help); ?></p><?php endif; ?>
		<?php if ($error !== null) : ?><p class="emol-field__error emol-error-label" id="<?php echo esc_attr($id . '-error'); ?>"><?php echo esc_html($error); ?></p><?php endif; ?>
		<div class="emol-field__control emol-input-wrapper <?php echo $field->type === 'date' ? 'emol-date-input' : 'emol-choices'; ?>">
			<?php if ($field->type === 'date') : ?>
				<?php
				$parts = [
					'day' => [__('Day', 'wp-eazymatch'), 2, 'bday-day'],
					'month' => [__('Month', 'wp-eazymatch'), 2, 'bday-month'],
					'year' => [__('Year', 'wp-eazymatch'), 4, 'bday-year'],
				];
				foreach ($parts as $part => [$label, $size, $autocomplete]) :
					$partId = $id . '-' . $part;
					?>
					<div class="emol-date-input__item">
						<label class="emol-date-input__label" for="<?php echo esc_attr($partId); ?>"><?php echo esc_html($label); ?></label>
						<input class="emol-input emol-input--w<?php echo esc_attr((string) $size); ?> emol-date-<?php echo esc_attr($part); ?>" id="<?php echo esc_attr($partId); ?>" name="<?php echo esc_attr($field->name . '-' . $part); ?>" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="<?php echo esc_attr((string) $size); ?>" autocomplete="<?php echo esc_attr(($field->attributes['autocomplete'] ?? '') === 'bday' ? $autocomplete : 'off'); ?>" value="<?php echo esc_attr((string) $state->value($field->name . '-' . $part)); ?>" <?php echo $field->required ? 'required' : ''; ?> <?php echo $error !== null ? 'aria-invalid="true"' : ''; ?> />
					</div>
				<?php endforeach; ?>
			<?php else : ?>
				<?php
				$selected = array_map('strval', (array) ($value === '' ? [] : $value));
				foreach ($field->options as $optionValue => $optionLabel) :
					$optionId = $id . '-' . sanitize_html_class((string) $optionValue);
					?>
					<div class="emol-choice">
						<input class="emol-choice__input <?php echo $field->type === 'radios' ? 'emol-radio-input' : 'emol-checkbox-input'; ?>" type="<?php echo $field->type === 'radios' ? 'radio' : 'checkbox'; ?>" id="<?php echo esc_attr($optionId); ?>" name="<?php echo esc_attr($field->type === 'checkboxes' ? $field->name . '[]' : $field->name); ?>" value="<?php echo esc_attr((string) $optionValue); ?>" <?php checked(in_array((string) $optionValue, $selected, true)); ?> <?php echo $field->required && $field->type === 'radios' ? 'required' : ''; ?> />
						<label class="emol-choice__label" for="<?php echo esc_attr($optionId); ?>"><?php echo esc_html((string) $optionLabel); ?></label>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	</fieldset>
<?php elseif ($field->type === 'consent') : ?>
	<div class="<?php echo View::classes($rowClasses); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- View::classes() en esc_attr() escapen zelf ?>" <?php echo $field->row !== '' ? 'id="' . esc_attr($field->row) . '"' : ''; ?>>
		<div class="emol-field__control emol-input-wrapper emol-choice">
			<input class="emol-choice__input" type="checkbox" value="on" <?php echo $common(['class' => 'emol-checkbox-input']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php checked(! empty($value)); ?> />
			<label class="emol-choice__label" for="<?php echo esc_attr($id); ?>"><?php echo esc_html($field->label); ?><?php echo $requiredMark; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
		</div>
		<?php if ($field->html !== '') : ?>
			<details class="emol-consent__statement" id="emolAvgStatement">
				<summary id="emol-read-ps"><?php esc_html_e('Read the privacy statement', 'wp-eazymatch'); ?></summary>
				<div class="emol-consent__text"><?php echo wp_kses_post($field->html); ?></div>
			</details>
		<?php endif; ?>
		<?php if ($error !== null) : ?><p class="emol-field__error emol-error-label" id="<?php echo esc_attr($id . '-error'); ?>"><?php echo esc_html($error); ?></p><?php endif; ?>
	</div>
<?php else : ?>
	<div class="<?php echo View::classes($rowClasses); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- View::classes() en esc_attr() escapen zelf ?>" <?php echo $field->row !== '' ? 'id="' . esc_attr($field->row) . '"' : ''; ?>>
		<label class="emol-field__label emol-label-wrapper" for="<?php echo esc_attr($id); ?>"><?php echo esc_html($field->label); ?><?php echo $requiredMark; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
		<?php if ($field->help !== '') : ?><p class="emol-field__help" id="<?php echo esc_attr($id . '-help'); ?>"><?php echo esc_html($field->help); ?></p><?php endif; ?>
		<div class="emol-field__control emol-input-wrapper">
			<?php if ($field->type === 'textarea') : ?>
				<textarea class="emol-input emol-textarea emol-text-input" rows="6" <?php echo $common(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_textarea((string) $value); ?></textarea>
			<?php elseif ($field->type === 'select') : ?>
				<select class="emol-select emol-select-input" <?php echo $common(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
					<?php if (! isset($field->options[''])) : ?><option value=""><?php esc_html_e('Choose…', 'wp-eazymatch'); ?></option><?php endif; ?>
					<?php foreach ($field->options as $optionValue => $optionLabel) : ?>
						<option value="<?php echo esc_attr((string) $optionValue); ?>" <?php selected((string) $value, (string) $optionValue); ?>><?php echo esc_html((string) $optionLabel); ?></option>
					<?php endforeach; ?>
				</select>
			<?php elseif ($field->type === 'file') : ?>
				<input class="emol-input emol-file emol-text-input" type="file" <?php echo $common(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> />
			<?php else : ?>
				<input class="emol-input emol-text-input" type="<?php echo esc_attr($field->type); ?>" value="<?php echo $field->type === 'password' ? '' : esc_attr((string) $value); ?>" <?php echo $common(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> />
			<?php endif; ?>
		</div>
		<?php if ($error !== null) : ?><p class="emol-field__error emol-error-label" id="<?php echo esc_attr($id . '-error'); ?>"><?php echo esc_html($error); ?></p><?php endif; ?>
	</div>
<?php endif; ?>
