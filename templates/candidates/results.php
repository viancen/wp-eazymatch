<?php
/**
 * Zoekresultaten in de cv-database, met paginering (`?page=N`, vanaf 0, zoals 7.x).
 *
 * @var list<array<string, mixed>> $items
 * @var int                        $total
 * @var int                        $page
 * @var int                        $pages
 * @var string                     $base_url
 * @var string                     $empty
 * @var string|null                $error
 */

use EazyMatch\WordPress\View\View;

defined('ABSPATH') || exit;
?>
<div class="emol emol-cv-results" aria-live="polite">
	<?php if ($error !== null) : ?>
		<p class="emol-notice emol-notice--error" role="alert"><?php echo esc_html($error); ?></p>
	<?php elseif ($total === 0) : ?>
		<p class="emol-notice emol-no-results"><?php echo wp_kses_post($empty); ?></p>
	<?php else : ?>
		<p id="emol-search-result-header" class="emol-cv-results__summary">
			<?php
			printf(
				/* translators: 1: number of profiles, 2: current page, 3: number of pages */
				esc_html__('Profiles: %1$s, page %2$s of %3$s', 'wp-eazymatch'),
				'<strong>' . esc_html(number_format_i18n($total)) . '</strong>',
				'<strong>' . esc_html(number_format_i18n($page + 1)) . '</strong>',
				esc_html(number_format_i18n($pages))
			);
			?>
		</p>
		<?php echo View::render('partials/pagination', ['page' => $page, 'pages' => $pages, 'base_url' => $base_url, 'position' => 'top', 'param' => 'page']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php foreach ($items as $item) : ?>
			<?php echo View::render('candidates/item', ['item' => $item]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endforeach; ?>
		<?php echo View::render('partials/pagination', ['page' => $page, 'pages' => $pages, 'base_url' => $base_url, 'position' => 'bottom', 'param' => 'page']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php endif; ?>
</div>
