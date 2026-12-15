<?php
/**
 * Eén vacature in een overzicht (compacte lijst en zoekresultaten).
 *
 * Overschrijven: kopieer naar {thema}/eazymatch/jobs/item.php.
 *
 * @var array<string, mixed> $item zie JobPresenter::listItem()
 */

use EazyMatch\WordPress\View\View;

defined('ABSPATH') || exit;
?>
<article class="<?php echo View::classes(array_merge(['emol-job', 'emol-job-result-item', $item['parity']], $item['status_classes'])); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- View::classes() en esc_attr() escapen zelf ?>">
	<?php if ($item['logo'] !== null) : ?>
		<div class="emol-job__logo emol-job-result-logo">
			<img src="<?php echo esc_url($item['logo'], ['http', 'https', 'data']); ?>" alt="" loading="lazy" decoding="async" />
		</div>
	<?php endif; ?>

	<h2 class="emol-job__title eazymatch_job_title">
		<a href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['name']); ?></a>
	</h2>

	<?php if ($item['competences'] !== []) : ?>
		<div class="emol-job__competences emol-job-result-competence">
			<?php foreach ($item['competences'] as $section) : ?>
				<div class="emol-job-result-competence-row">
					<div class="emol-job-result-competence-header"><?php echo esc_html($section['label']); ?></div>
					<div class="<?php echo View::classes(['emol-job-result-competence-items', $section['items'] === [] ? 'emol-job-result-competence-empty' : null]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- View::classes() escapet zelf ?>">
						<?php echo esc_html($section['items'] === [] ? __('None', 'wp-eazymatch') : implode(', ', $section['items'])); ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ($item['show_description']) : ?>
		<p class="<?php echo View::classes(['emol-job__summary', 'eazymatch_job_body', $item['is_teaser'] ? 'eazymatch_job_body-teaser' : null]); ?>"><?php echo esc_html($item['description']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- View::classes() en esc_attr() escapen zelf ?>&hellip;</p>
	<?php endif; ?>

	<?php foreach ($item['blocks'] as $block) : ?>
		<div class="emol-job__textblock eazymatch_job_textblock">
			<?php if ($block['title'] !== '') : ?>
				<div class="emol-job__textblock-title eazymatch_job_textblock-title"><?php echo esc_html($block['title']); ?></div>
			<?php endif; ?>
			<div class="emol-job__textblock-body eazymatch_job_textblock-body"><?php echo esc_html($block['text']); ?>&hellip;</div>
		</div>
	<?php endforeach; ?>

	<dl class="emol-job__meta">
		<?php if ($item['region'] !== '') : ?>
			<div class="emol-job__meta-item eazymatch_job_region"><dt class="screen-reader-text"><?php esc_html_e('Region', 'wp-eazymatch'); ?></dt><dd><?php echo esc_html($item['region']); ?></dd></div>
		<?php endif; ?>
		<?php if ($item['city'] !== '') : ?>
			<div class="emol-job__meta-item eazymatch_job_city"><dt class="screen-reader-text"><?php esc_html_e('City', 'wp-eazymatch'); ?></dt><dd><?php echo esc_html($item['city']); ?></dd></div>
		<?php endif; ?>
		<?php if ($item['date'] !== '') : ?>
			<div class="emol-job__meta-item eazymatch_job_date">
				<dt class="emol-search-label emol-jobs-search-label-date"><?php esc_html_e('Posted on', 'wp-eazymatch'); ?></dt>
				<dd class="emol-job-search-value emol-job-search-value-date"><?php echo esc_html($item['date']); ?></dd>
			</div>
		<?php endif; ?>
		<?php if ($item['startdate'] !== '') : ?>
			<div class="emol-job__meta-item eazymatch_job_startdate">
				<dt class="emol-search-label emol-job-search-label-startdate"><?php esc_html_e('Start date', 'wp-eazymatch'); ?></dt>
				<dd class="emol-job-search-value emol-job-search-value-startdate"><?php echo esc_html($item['startdate']); ?></dd>
			</div>
		<?php endif; ?>
		<?php if ($item['enddate'] !== '') : ?>
			<div class="emol-job__meta-item eazymatch_job_enddate">
				<dt class="emol-search-label emol-job-search-label-enddate"><?php esc_html_e('End date', 'wp-eazymatch'); ?></dt>
				<dd class="emol-job-search-value emol-job-search-value-enddate"><?php echo esc_html($item['enddate']); ?></dd>
			</div>
		<?php endif; ?>
		<?php if ($item['hours'] !== '') : ?>
			<div class="emol-job__meta-item eazymatch_job_hours">
				<dt class="emol-search-label emol-job-search-label-hours"><?php esc_html_e('Hours', 'wp-eazymatch'); ?></dt>
				<dd class="emol-job-search-value emol-job-search-value-hours"><?php echo esc_html($item['hours']); ?></dd>
			</div>
		<?php endif; ?>
	</dl>

	<div class="emol-job__actions eazymatch_job_toolbar">
		<a class="emol-job__apply" href="<?php echo esc_url($item['apply_url']); ?>" rel="nofollow"><?php esc_html_e('Apply now', 'wp-eazymatch'); ?><span class="screen-reader-text">: <?php echo esc_html($item['name']); ?></span></a>
		<a class="emol-job__more" href="<?php echo esc_url($item['url']); ?>"><?php esc_html_e('Read more', 'wp-eazymatch'); ?><span class="screen-reader-text">: <?php echo esc_html($item['name']); ?></span></a>
	</div>
	<div class="emol-result-seperator" aria-hidden="true"></div>
</article>
