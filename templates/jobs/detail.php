<?php
/**
 * Eén vacature: [eazymatch view="job"] en de virtuele vacaturepagina.
 *
 * @var array<string, mixed> $job     zie JobPresenter::detail()
 * @var string               $sharing deelknoppen (HTML)
 * @var string               $schema  JobPosting JSON-LD (HTML)
 */

use EazyMatch\WordPress\View\View;

defined('ABSPATH') || exit;

$apply = static function (string $position) use ($job): void {
	?>
	<div class="emol-job-detail__apply emol-job-apply emol-job-apply-<?php echo esc_attr($position); ?>">
		<a href="<?php echo esc_url($job['apply_url']); ?>" class="emol-button emol-button-apply emol-apply-button" rel="nofollow"><?php esc_html_e('Apply', 'wp-eazymatch'); ?></a>
		<?php if ($job['apply_email'] !== null) : ?>
			<a href="<?php echo esc_url($job['apply_email']['href'], ['mailto']); ?>" class="emol-apply-button-email"><?php echo esc_html($job['apply_email']['label']); ?></a>
		<?php endif; ?>
	</div>
	<?php
};
?>
<article id="emol-job-container" class="<?php echo View::classes(array_merge(['emol', 'emol-job-detail', 'emol-job-details-page'], $job['status_classes'])); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- View::classes() en esc_attr() escapen zelf ?>">
	<div class="<?php echo View::classes($job['status_sub_classes']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- View::classes() en esc_attr() escapen zelf ?>" aria-hidden="true"></div>
	<h2 class="emol-job-detail__title emol-job-heading emol-job-title"><?php echo esc_html($job['name']); ?></h2>

	<div id="emol-job-body" class="emol-job-detail__body">
		<?php if ($job['logo'] !== null) : ?>
			<div class="emol-job-detail__logo emol-job-picture">
				<img src="<?php echo esc_url($job['logo'], ['http', 'https', 'data']); ?>" alt="" decoding="async" />
			</div>
		<?php endif; ?>

		<?php if ($job['description'] !== '') : ?>
			<div class="emol-job-detail__description emol-job-meta-description"><?php echo View::html($job['description']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>

		<dl class="emol-job-detail__facts">
			<div class="emol-job-detail__fact">
				<dt class="emol-job-body-col1"><?php esc_html_e('Code', 'wp-eazymatch'); ?></dt>
				<dd class="emol-job-body-col2"><?php echo esc_html($job['code']); ?></dd>
			</div>
			<?php if ($job['region'] !== '') : ?>
				<div class="emol-job-detail__fact">
					<dt class="emol-job-body-col1"><?php esc_html_e('Region', 'wp-eazymatch'); ?></dt>
					<dd><?php echo esc_html($job['region']); ?></dd>
				</div>
			<?php endif; ?>
			<div class="emol-job-detail__fact">
				<dt class="emol-job-body-col1"><?php echo esc_html(eazymatch_terms(__('{Job} date', 'wp-eazymatch'))); ?></dt>
				<dd><?php echo esc_html($job['date']); ?></dd>
			</div>
		</dl>
	</div>

	<?php $apply('top'); ?>

	<?php if ($job['blocks'] !== []) : ?>
		<div class="emol-job-detail__texts emol-job-textblocks">
			<?php foreach ($job['blocks'] as $block) : ?>
				<section class="emol-job-detail__text emol-job-textblock">
					<h3 class="emol-job-textblock-heading"><?php echo esc_html($block['title']); ?></h3>
					<div class="emol-job-paragraph emol-job-textblock-body"><?php echo View::html($block['html']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				</section>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ($job['competences'] !== []) : ?>
		<section class="emol-job-detail__competences emol-job-competences">
			<h3 class="emol-job-heading"><?php echo esc_html(eazymatch_terms(__('Features of this {job}', 'wp-eazymatch'))); ?></h3>
			<?php echo View::render('partials/competence-tree', ['nodes' => $job['competences']]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</section>
	<?php endif; ?>

	<?php if ($job['manager'] !== null) : ?>
		<?php $manager = $job['manager']; ?>
		<aside id="emol-job-manager-contact-table" class="emol-job-detail__contact emol-manager-contact-table">
			<?php if ($manager['heading'] !== '') : ?>
				<h3 class="emol-job-heading"><?php echo esc_html($manager['heading']); ?></h3>
			<?php endif; ?>
			<?php if ($manager['photo'] !== '') : ?>
				<div class="emol-manager-photo-container"><img class="emol-manager-picture" src="<?php echo esc_url($manager['photo']); ?>" alt="<?php echo esc_attr($manager['name']); ?>" loading="lazy" /></div>
			<?php endif; ?>
			<div class="emol-manager-contact-info">
				<div class="emol-manager-name"><?php echo esc_html($manager['name']); ?></div>
				<?php if ($manager['email'] !== '') : ?>
					<div class="emol-manager-email"><a href="<?php echo esc_url('mailto:' . $manager['email'], ['mailto']); ?>"><?php echo esc_html($manager['email']); ?></a></div>
				<?php endif; ?>
				<?php if ($manager['phone'] !== '') : ?>
					<div class="emol-manager-phone"><a href="<?php echo esc_url('tel:' . preg_replace('/[^0-9+]/', '', $manager['phone']), ['tel']); ?>"><?php echo esc_html($manager['phone']); ?></a></div>
				<?php endif; ?>
				<div class="emol-manager-contact-text"><?php echo wp_kses_post(nl2br($manager['text'])); ?></div>
			</div>
		</aside>
		<div class="emol-manager-bottom" aria-hidden="true"></div>
	<?php endif; ?>

	<?php $apply('bottom'); ?>
</article>
<?php
echo $sharing; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- partial escapet zelf
echo $schema; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON via wp_json_encode
