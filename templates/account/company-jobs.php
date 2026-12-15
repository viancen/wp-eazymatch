<?php
/**
 * @var list<array{id: int, name: string, start: string, end: string, online: bool}> $rows
 * @var list<array<string, mixed>> $menu
 */

use EazyMatch\WordPress\View\View;

defined('ABSPATH') || exit;
?>
<div class="emol emol-account emol-account--company">
	<?php echo View::render('account/company-menu', ['menu' => $menu]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<table class="emol-table emol-account-table">
		<thead><tr><th scope="col">#</th><th scope="col"><?php echo esc_html(eazymatch_terms(__('{Job}', 'wp-eazymatch'))); ?></th><th scope="col"><?php esc_html_e('Start date', 'wp-eazymatch'); ?></th><th scope="col"><?php esc_html_e('End date', 'wp-eazymatch'); ?></th><th scope="col"><?php esc_html_e('Status', 'wp-eazymatch'); ?></th></tr></thead>
		<tbody>
			<?php foreach ($rows as $row) : ?>
				<tr>
					<td>#<?php echo esc_html((string) $row['id']); ?></td>
					<td><?php echo esc_html($row['name']); ?></td>
					<td><?php echo esc_html($row['start']); ?></td>
					<td><?php echo esc_html($row['end']); ?></td>
					<td><span class="emol-status emol-status--<?php echo $row['online'] ? 'online' : 'offline'; ?>"><?php echo $row['online'] ? esc_html__('Online', 'wp-eazymatch') : esc_html__('Offline', 'wp-eazymatch'); ?></span></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
