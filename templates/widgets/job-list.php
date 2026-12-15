<?php
/**
 * Vacaturelijst in een widget.
 *
 * @var string                     $id
 * @var string                     $prefix
 * @var list<array<string, mixed>> $jobs
 * @var bool                       $show_description
 * @var string                     $more_url
 * @var string                     $empty
 */

use EazyMatch\WordPress\Routing\Urls;
use EazyMatch\WordPress\Settings\Options;

defined('ABSPATH') || exit;
?>
<div class="emol emol-widget emol_widget" id="<?php echo esc_attr($id); ?>">
	<?php if ($jobs === []) : ?>
		<p class="emol-notice emol-no-results"><?php echo wp_kses_post($empty); ?></p>
	<?php else : ?>
		<ul class="emol-widget__list">
			<?php foreach ($jobs as $index => $job) : ?>
				<li class="<?php echo $index % 2 === 0 ? 'odd' : 'even'; ?>">
					<a href="<?php echo esc_url(Urls::job($job)); ?>"><?php echo esc_html((string) ($job['name'] ?? '')); ?></a>
					<?php if ($show_description && ! empty($job['description'])) : ?>
						<div class="<?php echo esc_attr($prefix === 'emol_top5jobs' ? 'emol_typejobs_description' : $prefix . '_description'); ?>"><?php echo esc_html(wp_strip_all_tags((string) $job['description'])); ?></div>
					<?php endif; ?>
					<?php if (Options::bool('emol_job_search_region') && ! empty($job['Address']['Region']['name'])) : ?>
						<div class="<?php echo esc_attr($prefix . '_region'); ?>"><?php echo esc_html((string) $job['Address']['Region']['name']); ?></div>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="emol-submit-wrapper" id="<?php echo esc_attr($prefix . '_findmore'); ?>"><a href="<?php echo esc_url($more_url); ?>" class="emol-button emol-button-showalljobs"><?php echo esc_html(eazymatch_terms(__('View all {jobs}', 'wp-eazymatch'))); ?></a></p>
	<?php endif; ?>
</div>
