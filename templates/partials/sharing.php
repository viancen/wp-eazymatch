<?php
/**
 * Deelknoppen onder een vacature (Connectiviteit › Deelknoppen).
 *
 * @var string                                                      $title
 * @var string                                                      $url
 * @var list<array{id: string, label: string, href: string, mode: string}> $items
 */

defined('ABSPATH') || exit;
?>
<div class="emol emol-sharing emol-sharing-section" data-share-title="<?php echo esc_attr($title); ?>" data-share-url="<?php echo esc_url($url); ?>">
	<p class="emol-sharing__label emol-share-label" id="emol-share-label"><?php esc_html_e('Share', 'wp-eazymatch'); ?></p>
	<div id="emol-share-btns" class="emol-sharing__buttons emol-share-btns" role="group" aria-labelledby="emol-share-label">
		<button type="button" class="emol-share-btn emol-share-btn-native" data-share="native" hidden><?php esc_html_e('Share', 'wp-eazymatch'); ?></button>
		<?php foreach ($items as $item) : ?>
			<a class="emol-share-btn emol-share-btn-<?php echo esc_attr($item['id']); ?>" href="<?php echo esc_url($item['href'], ['http', 'https', 'mailto']); ?>" data-share="<?php echo esc_attr($item['mode']); ?>" rel="noopener noreferrer nofollow" target="_blank">
				<span><?php echo esc_html($item['label']); ?></span><span class="screen-reader-text"> <?php esc_html_e('(opens in a new window)', 'wp-eazymatch'); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
</div>
