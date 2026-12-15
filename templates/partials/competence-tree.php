<?php
/**
 * Competentieboom van een vacature of kandidaat. Niveau 0 is een groep, niveau 1 een kop met lijst,
 * dieper zijn lijstitems; de classes `competence-level-N` zijn die van 7.x.
 *
 * @var list<array{name: string, level: int, children: list<array<string, mixed>>}> $nodes
 */

use EazyMatch\WordPress\View\View;

defined('ABSPATH') || exit;

foreach ($nodes as $node) :
	$level = (int) $node['level'];
	if ($level === 0) :
		?>
		<div class="competence-level-0"><?php echo View::render('partials/competence-tree', ['nodes' => $node['children']]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	<?php elseif ($level === 1) : ?>
		<div class="competence-level-1">
			<h4><?php echo esc_html($node['name']); ?></h4>
			<?php if ($node['children'] !== []) : ?>
				<ul><?php echo View::render('partials/competence-tree', ['nodes' => $node['children']]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></ul>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<li class="competence-level-<?php echo esc_attr((string) $level); ?>">
			<?php echo esc_html($node['name']); ?>
			<?php if ($node['children'] !== []) : ?>
				<ul><?php echo View::render('partials/competence-tree', ['nodes' => $node['children']]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></ul>
			<?php endif; ?>
		</li>
		<?php
	endif;
endforeach;
