<?php
/** @var list<array{label: string, url: string, current: bool}> $menu */

defined('ABSPATH') || exit;
?>
<nav class="emol-account__tabs" aria-label="<?php esc_attr_e('Account', 'wp-eazymatch'); ?>">
	<ul>
		<?php foreach ($menu as $item) : ?>
			<li><a href="<?php echo esc_url($item['url']); ?>" <?php echo $item['current'] ? 'aria-current="page" class="is-current"' : ''; ?>><?php echo esc_html($item['label']); ?></a></li>
		<?php endforeach; ?>
	</ul>
</nav>
