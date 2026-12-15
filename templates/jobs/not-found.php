<?php
/**
 * Vacature bestaat niet (meer) of is vervuld.
 *
 * @var string $search_url
 * @var string $message eigen melding uit het beheer (`emol_job_offline`), mag leeg zijn
 */

defined('ABSPATH') || exit;
?>
<div class="emol emol-job-not-found eazymatch-view-job-404">
	<?php if ($message !== '') : ?>
		<?php echo wp_kses_post(wpautop($message)); ?>
	<?php else : ?>
		<p><?php echo esc_html(eazymatch_terms(__('Unfortunately this {job} has been filled.', 'wp-eazymatch'))); ?></p>
	<?php endif; ?>
	<p><a id="eazymatch-404-link-vacature" class="emol-button" href="<?php echo esc_url($search_url); ?>"><?php echo esc_html(eazymatch_terms(__('View all {jobs}', 'wp-eazymatch'))); ?></a></p>
</div>
