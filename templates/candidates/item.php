<?php
/**
 * Eén kandidaat in een overzicht (cv-database).
 *
 * @var array<string, mixed> $item zie CandidatePages::item()
 */

use EazyMatch\WordPress\View\View;

defined('ABSPATH') || exit;
?>
<article class="<?php echo View::classes(['emol-cv', 'emol-cv-result-item', $item['parity']]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- View::classes() en esc_attr() escapen zelf ?>">
	<?php if ($item['picture'] !== null) : ?>
		<div class="emol-cv__picture emol-cv-result-picture"><a href="<?php echo esc_url($item['url']); ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url($item['picture'], ['http', 'https', 'data']); ?>" alt="" loading="lazy" decoding="async" /></a></div>
	<?php endif; ?>
	<h2 class="emol-cv__title emol-cv-title"><a href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['title']); ?></a></h2>
	<?php if ($item['city'] !== '') : ?>
		<p class="emol-cv__city emol-cv-city"><?php echo esc_html($item['city']); ?></p>
	<?php endif; ?>
	<?php if ($item['description'] !== '') : ?>
		<p class="emol-cv__summary emol-cv-body"><?php echo esc_html(wp_strip_all_tags($item['description'])); ?></p>
	<?php endif; ?>
	<div class="emol-cv__actions emol-cv-toolbar">
		<a href="<?php echo esc_url($item['react_url']); ?>" rel="nofollow"><?php esc_html_e('Request more information', 'wp-eazymatch'); ?><span class="screen-reader-text">: <?php echo esc_html($item['title']); ?></span></a>
		<a href="<?php echo esc_url($item['url']); ?>"><?php esc_html_e('Read more', 'wp-eazymatch'); ?><span class="screen-reader-text">: <?php echo esc_html($item['title']); ?></span></a>
	</div>
	<div class="emol-result-seperator" aria-hidden="true"></div>
</article>
