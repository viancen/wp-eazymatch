<?php
/**
 * Profiel van één kandidaat uit de cv-database.
 *
 * @var array<string, mixed> $candidate
 */

use EazyMatch\WordPress\View\View;

defined('ABSPATH') || exit;
?>
<article id="emol-cv-container" class="emol emol-cv-detail">
	<p class="emol-cv-detail__code emol-cv-slogan"><?php echo esc_html($candidate['code']); ?></p>
	<div id="emol-cv-body" class="emol-cv-detail__body">
		<?php if ($candidate['picture'] !== null) : ?>
			<div class="emol-cv-detail__picture emol-cv-result-picture"><img src="<?php echo esc_url($candidate['picture'], ['http', 'https', 'data']); ?>" alt="" decoding="async" /></div>
		<?php endif; ?>
		<dl class="emol-cv-detail__facts">
			<?php if ($candidate['city'] !== '') : ?>
				<div><dt class="emol-cv-body-col1"><?php esc_html_e('City', 'wp-eazymatch'); ?></dt><dd><?php echo esc_html($candidate['city']); ?></dd></div>
			<?php endif; ?>
			<div><dt class="emol-cv-body-col1"><?php esc_html_e('Gender', 'wp-eazymatch'); ?></dt><dd><?php echo esc_html($candidate['gender']); ?></dd></div>
			<?php if ($candidate['age'] !== '') : ?>
				<div><dt class="emol-cv-body-col1"><?php esc_html_e('Age', 'wp-eazymatch'); ?></dt><dd><?php echo esc_html($candidate['age']); ?></dd></div>
			<?php endif; ?>
			<div><dt class="emol-cv-body-col1"><?php esc_html_e('Available from', 'wp-eazymatch'); ?></dt><dd><?php echo esc_html($candidate['available_from']); ?></dd></div>
		</dl>
	</div>
	<?php if ($candidate['description'] !== '') : ?>
		<h2 class="emol-cv-heading"><?php echo esc_html(eazymatch_terms(__('About this {applicant}', 'wp-eazymatch'))); ?></h2>
		<div class="emol-cv-paragraph"><?php echo wp_kses_post(wpautop($candidate['description'])); ?></div>
	<?php endif; ?>
	<?php if ($candidate['competences'] !== []) : ?>
		<section class="emol-cv-competences">
			<h3 class="emol-cv-heading"><?php esc_html_e('Match profile', 'wp-eazymatch'); ?></h3>
			<?php echo View::render('partials/competence-tree', ['nodes' => $candidate['competences']]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</section>
	<?php endif; ?>
	<div class="emol-cv-apply">
		<a href="<?php echo esc_url($candidate['react_url']); ?>" class="emol-button emol-button-apply emol-apply-button" rel="nofollow"><?php esc_html_e('Request more information', 'wp-eazymatch'); ?></a>
	</div>
</article>
