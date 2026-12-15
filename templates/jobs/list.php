<?php
/**
 * Compacte vacaturelijst: [eazymatch view="jobs"] en het blok "Vacatures".
 *
 * @var list<array<string, mixed>> $items zie JobPresenter::listItem()
 * @var string                     $empty  melding zonder resultaten (uit het beheer)
 */

use EazyMatch\WordPress\View\View;

defined('ABSPATH') || exit;
?>
<div class="emol emol-job-list eazymatch-job-list">
	<?php if ($items === []) : ?>
		<p class="emol-notice emol-no-results"><?php echo wp_kses_post($empty); ?></p>
	<?php else : ?>
		<?php foreach ($items as $item) : ?>
			<?php echo View::render('jobs/item', ['item' => $item]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escapet zelf ?>
		<?php endforeach; ?>
	<?php endif; ?>
</div>
