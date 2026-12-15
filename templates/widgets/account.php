<?php
/**
 * Ingelogde bezoeker in de inlogwidget.
 *
 * @var string                                     $name
 * @var string|null                                $picture
 * @var list<array{label: string, url: string}>    $links
 */

defined('ABSPATH') || exit;
?>
<div class="emol emol-widget emol_widget" id="eazymatch_login_widget">
	<p id="emol-loggedinas"><?php esc_html_e('Logged in as', 'wp-eazymatch'); ?> <span class="emol-loginname"><?php echo esc_html($name); ?></span></p>
	<?php if ($picture !== null) : ?>
		<div id="emol-account-pic-widget"><img src="<?php echo esc_url($picture, ['data']); ?>" alt="" /></div>
	<?php endif; ?>
	<ul id="emol-applicant-account-menu">
		<?php foreach ($links as $link) : ?>
			<li><a href="<?php echo esc_url($link['url']); ?>"><?php echo esc_html($link['label']); ?></a></li>
		<?php endforeach; ?>
	</ul>
</div>
