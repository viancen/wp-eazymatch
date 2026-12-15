<?php
/**
 * @var list<array{id: int, name: string, tags: list<array{name: string, url: string}>}> $groups
 * @var string $pretext
 */

defined('ABSPATH') || exit;
?>
<div class="emol emol-widget emol_widget" id="emol_tag_widget">
	<?php foreach ($groups as $group) : ?>
		<div class="emol-tag-wrapper tag-group-<?php echo esc_attr((string) $group['id']); ?>">
			<h3 class="emol-tag-header"><?php echo esc_html($group['name']); ?></h3>
			<ul class="emol-tags">
				<?php foreach ($group['tags'] as $tag) : ?>
					<li><a href="<?php echo esc_url($tag['url']); ?>" class="emol-tag"><?php echo esc_html(trim($pretext . ' ' . $tag['name'])); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endforeach; ?>
</div>
