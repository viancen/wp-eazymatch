<?php
/**
 * Zoekresultaten met paginering: [eazymatch view="jobpage"].
 *
 * @var list<array<string, mixed>> $items
 * @var int                        $total
 * @var int                        $page        huidige pagina, vanaf 0
 * @var int                        $pages       aantal pagina's
 * @var string                     $base_url    URL van deze zoekopdracht zonder paginanummer
 * @var string                     $empty       melding zonder resultaten
 * @var string|null                $error       melding als Core niet bereikbaar is
 */

use EazyMatch\WordPress\View\View;

defined('ABSPATH') || exit;
?>
<div class="emol emol-job-results" aria-live="polite">
	<?php if ($error !== null) : ?>
		<p class="emol-notice emol-notice--error" role="alert"><?php echo esc_html($error); ?></p>
	<?php elseif ($total === 0) : ?>
		<p class="emol-notice emol-no-results"><?php echo wp_kses_post($empty); ?></p>
	<?php else : ?>
		<p id="emol-search-result-header" class="emol-job-results__summary">
			<?php
			printf(
				/* translators: 1: number of jobs, 2: current page, 3: number of pages */
				esc_html(eazymatch_terms(__('{Jobs}: %1$s, page %2$s of %3$s', 'wp-eazymatch'))),
				'<strong>' . esc_html(number_format_i18n($total)) . '</strong>',
				'<strong>' . esc_html(number_format_i18n($page + 1)) . '</strong>',
				esc_html(number_format_i18n($pages))
			);
			?>
		</p>
		<?php echo View::render('partials/pagination', ['page' => $page, 'pages' => $pages, 'base_url' => $base_url, 'position' => 'top']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<div class="emol-job-results__items">
			<?php foreach ($items as $item) : ?>
				<?php echo View::render('jobs/item', ['item' => $item]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endforeach; ?>
		</div>
		<?php echo View::render('partials/pagination', ['page' => $page, 'pages' => $pages, 'base_url' => $base_url, 'position' => 'bottom']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php endif; ?>
</div>
