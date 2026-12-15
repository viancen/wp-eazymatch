<?php
/**
 * Boom met vinkjes. Een vinkje bij een kind zet ook de ouder aan (script), zoals in 7.x.
 *
 * @var \EazyMatch\WordPress\Accounts\Fields\CheckTreeField $field
 */

defined('ABSPATH') || exit;

$selected = $field->selected();
$render = static function (array $items, int $level) use (&$render, $field, $selected): void {
	if ($items === []) {
		return;
	}
	echo '<ul class="emol_checktree_map emol_checktree_map_' . esc_attr((string) $level) . '">';
	foreach ($items as $item) {
		$itemId = $field->id() . '_' . (int) ($item['id'] ?? 0);
		echo '<li class="emol_checktree_leaf emol_checktree_leaf_' . esc_attr((string) $level) . '">';
		echo '<input type="checkbox" value="' . esc_attr((string) (int) ($item['id'] ?? 0)) . '" name="' . esc_attr($field->name()) . '[]" id="' . esc_attr($itemId) . '"' . (in_array((string) (int) ($item['id'] ?? 0), $selected, true) ? ' checked' : '') . ' />';
		echo ' <label for="' . esc_attr($itemId) . '">' . esc_html((string) ($item['name'] ?? '')) . '</label>';
		if (is_array($item['children'] ?? null)) {
			$render($item['children'], $level + 1);
		}
		echo '</li>';
	}
	echo '</ul>';
};
?>
<fieldset class="emol-fieldset">
	<legend class="emol-field__label"><?php echo esc_html($field->label()); ?></legend>
	<div id="<?php echo esc_attr($field->id()); ?>" class="emol_checktree" data-emol-checktree>
		<?php $render($field->items(), 0); ?>
	</div>
</fieldset>
