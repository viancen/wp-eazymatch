<?php
/**
 * @var list<array<string, mixed>> $candidates
 * @var bool                       $show_description
 * @var string                     $more_url
 * @var string                     $empty
 */

use EazyMatch\WordPress\Routing\Urls;

defined('ABSPATH') || exit;
?>
<div class="emol emol-widget emol_widget" id="emol_typecv_widget">
	<?php if ($candidates === []) : ?>
		<p class="emol-notice emol-no-results"><?php echo wp_kses_post($empty); ?></p>
	<?php else : ?>
		<ul class="emol-widget__list">
			<?php foreach ($candidates as $index => $candidate) : ?>
				<li class="<?php echo $index % 2 === 0 ? 'odd' : 'even'; ?>">
					<a href="<?php echo esc_url(Urls::cv($candidate)); ?>"><?php echo esc_html((string) ($candidate['title'] ?? '')); ?></a>
					<?php if ($show_description && ! empty($candidate['description'])) : ?>
						<div class="emol_typecv_description"><?php echo esc_html(wp_strip_all_tags((string) $candidate['description'])); ?></div>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="emol-submit-wrapper" id="emol_typecv_findmore"><a href="<?php echo esc_url($more_url); ?>" class="emol-button emol-button-showallcv"><?php esc_html_e('View all profiles', 'wp-eazymatch'); ?></a></p>
	<?php endif; ?>
</div>
