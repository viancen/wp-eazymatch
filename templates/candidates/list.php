<?php
/**
 * Compacte lijst uit de cv-database: [eazymatch view="cv"].
 *
 * @var list<array<string, mixed>> $items
 * @var string                     $empty
 * @var string                     $more_url
 */

use EazyMatch\WordPress\View\View;

defined('ABSPATH') || exit;
?>
<div class="emol emol-cv-list emol-cv-block">
	<?php if ($items === []) : ?>
		<p class="emol-notice emol-no-results"><?php echo wp_kses_post($empty); ?></p>
	<?php else : ?>
		<?php foreach ($items as $item) : ?>
			<?php echo View::render('candidates/item', ['item' => $item]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endforeach; ?>
		<p class="emol-cv-list__more emol-pagnation-readmore"><a href="<?php echo esc_url($more_url); ?>"><?php esc_html_e('View all profiles', 'wp-eazymatch'); ?></a></p>
	<?php endif; ?>
</div>
