<?php
/**
 * Paginering met `?emol-page=N` (vanaf 0), zoals in 7.x.
 *
 * @var int    $page
 * @var int    $pages
 * @var string $base_url
 * @var string $position top|bottom
 * @var string|null $param    queryparameter (standaard emol-page)
 */

defined('ABSPATH') || exit;

if ($pages <= 1) {
	return;
}

$param = $param ?? 'emol-page';
$link = static fn (int $target): string => $target === 0 ? remove_query_arg($param, $base_url) : add_query_arg($param, $target, $base_url);
$first = max(0, $page - 2);
$last = min($pages - 1, $page + 2);
?>
<nav class="emol-pagination-nav emol-page-navigation emol-page-navigation-<?php echo esc_attr($position); ?>" aria-label="<?php esc_attr_e('Pages', 'wp-eazymatch'); ?>">
	<ul class="emol-pagination">
		<?php if ($page > 0) : ?>
			<li><a href="<?php echo esc_url($link(0)); ?>" aria-label="<?php esc_attr_e('First page', 'wp-eazymatch'); ?>">&laquo;</a></li>
			<li><a href="<?php echo esc_url($link($page - 1)); ?>" rel="prev" aria-label="<?php esc_attr_e('Previous page', 'wp-eazymatch'); ?>">&lsaquo;</a></li>
		<?php endif; ?>
		<?php for ($i = $first; $i <= $last; $i++) : ?>
			<li>
				<?php if ($i === $page) : ?>
					<span class="emol-active" aria-current="page"><?php echo esc_html(number_format_i18n($i + 1)); ?></span>
				<?php else : ?>
					<a href="<?php echo esc_url($link($i)); ?>"><?php echo esc_html(number_format_i18n($i + 1)); ?></a>
				<?php endif; ?>
			</li>
		<?php endfor; ?>
		<?php if ($page < $pages - 1) : ?>
			<li><a href="<?php echo esc_url($link($page + 1)); ?>" rel="next" aria-label="<?php esc_attr_e('Next page', 'wp-eazymatch'); ?>">&rsaquo;</a></li>
			<li><a href="<?php echo esc_url($link($pages - 1)); ?>" aria-label="<?php esc_attr_e('Last page', 'wp-eazymatch'); ?>">&raquo;</a></li>
		<?php endif; ?>
	</ul>
</nav>
