<?php
/**
 * @var list<array{date: string, applicant: string, job: string, status: string, description: string}> $rows
 * @var list<array<string, mixed>> $menu
 */

use EazyMatch\WordPress\View\View;

defined('ABSPATH') || exit;
?>
<div class="emol emol-account emol-account--company">
	<?php echo View::render('account/company-menu', ['menu' => $menu]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<table class="emol-table emol-account-table">
		<thead><tr><th scope="col"><?php esc_html_e('Date changed', 'wp-eazymatch'); ?></th><th scope="col"><?php echo esc_html(eazymatch_terms(__('{Applicant}', 'wp-eazymatch'))); ?></th><th scope="col"><?php echo esc_html(eazymatch_terms(__('{Job}', 'wp-eazymatch'))); ?></th><th scope="col"><?php esc_html_e('Status', 'wp-eazymatch'); ?></th></tr></thead>
		<tbody>
			<?php foreach ($rows as $row) : ?>
				<tr>
					<td><?php echo esc_html($row['date']); ?></td>
					<td><span class="emol-mediation-title"><?php echo esc_html($row['applicant']); ?></span></td>
					<td><span class="emol-mediation-title"><?php echo esc_html($row['job']); ?></span></td>
					<td><?php echo esc_html($row['status']); ?></td>
				</tr>
				<tr><td colspan="4"><div class="emol-mediation-description"><?php echo $row['description'] !== '' ? wp_kses_post($row['description']) : '<em>' . esc_html__('No description', 'wp-eazymatch') . '</em>'; ?></div></td></tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
