<?php
/**
 * Zoekformulier voor vacatures. Werkt ook zonder JavaScript (GET naar de zoekpagina, die doorstuurt naar
 * het zoekpad van 7.x, bijvoorbeeld /vacatures/free,zorg,location,3511AB,10/).
 *
 * @var string                                                                      $title
 * @var string                                                                      $button
 * @var string                                                                      $reset
 * @var string                                                                      $action
 * @var string                                                                      $base
 * @var string                                                                      $free
 * @var string                                                                      $place
 * @var int                                                                         $range
 * @var string                                                                      $province
 * @var list<array<string, mixed>>                                                  $provinces
 * @var list<array{id: int, name: string, options: list<array{id: int, name: string}>}> $groups
 * @var list<int>                                                                   $selected
 * @var string                                                                      $id  prefix voor unieke id's
 */

defined('ABSPATH') || exit;

$ranges = [5, 10, 15, 25, 50];
$uid = $id === 'emol' ? '' : $id . '-';
?>
<div class="emol emol-search emol_widget" id="<?php echo esc_attr($uid . 'emol_search_widget'); ?>">
	<?php if ($title !== '') : ?>
		<h2 class="emol-search__title"><?php echo esc_html($title); ?></h2>
	<?php endif; ?>
	<form class="emol-search__form" method="get" action="<?php echo esc_url($action); ?>" role="search" data-emol-search="<?php echo esc_attr($base); ?>">
		<input type="hidden" name="emol_search" value="jobs" />

		<div class="emol-field emol-free-search">
			<label class="emol-field__label" for="<?php echo esc_attr($uid . 'emol-free-search-input'); ?>"><?php esc_html_e('Search', 'wp-eazymatch'); ?></label>
			<div id="<?php echo esc_attr($uid . 'emol-free-input'); ?>" class="emol-field__control">
				<input type="search" class="emol-input emol-text-input noautosubmit" name="emol_free" value="<?php echo esc_attr($free); ?>" id="<?php echo esc_attr($uid . 'emol-free-search-input'); ?>" autocomplete="off" />
			</div>
		</div>

		<div class="emol-field emol-location-search">
			<label class="emol-field__label" for="<?php echo esc_attr($uid . 'emol-zipcode-search-input'); ?>"><?php esc_html_e('Postcode or city / distance', 'wp-eazymatch'); ?></label>
			<div id="<?php echo esc_attr($uid . 'emol-location-input'); ?>" class="emol-field__control emol-field__control--inline">
				<input type="text" class="emol-input emol-text-input" name="emol_place" value="<?php echo esc_attr($place); ?>" id="<?php echo esc_attr($uid . 'emol-zipcode-search-input'); ?>" autocomplete="postal-code" />
				<label class="screen-reader-text" for="<?php echo esc_attr($uid . 'emol-range-search-input'); ?>"><?php esc_html_e('Distance', 'wp-eazymatch'); ?></label>
				<select class="emol-select emol-text-input" name="emol_range" id="<?php echo esc_attr($uid . 'emol-range-search-input'); ?>">
					<?php foreach ($ranges as $km) : ?>
						<option value="<?php echo esc_attr((string) $km); ?>" <?php selected($range, $km); ?>>
							<?php
							/* translators: %d: distance in kilometres */
							echo esc_html(sprintf(__('%d km', 'wp-eazymatch'), $km));
							?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>

		<?php if ($provinces !== []) : ?>
			<div class="emol-field emol-province-search">
				<label class="emol-field__label" for="<?php echo esc_attr($uid . 'emol-province-search-input'); ?>"><?php esc_html_e('Province', 'wp-eazymatch'); ?></label>
				<div id="<?php echo esc_attr($uid . 'emol-province-input'); ?>" class="emol-field__control">
					<select class="emol-select emol-province-search-input" name="emol_province" id="<?php echo esc_attr($uid . 'emol-province-search-input'); ?>">
						<option value=""><?php esc_html_e('All provinces', 'wp-eazymatch'); ?></option>
						<?php foreach ($provinces as $item) : ?>
							<option value="<?php echo esc_attr((string) ($item['id'] ?? '')); ?>" <?php selected((string) ($item['id'] ?? ''), $province); ?>><?php echo esc_html((string) ($item['name'] ?? '')); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
		<?php endif; ?>

		<?php foreach ($groups as $group) : ?>
			<div class="emol-field emol-competence-list-<?php echo esc_attr((string) $group['id']); ?>">
				<label class="emol-field__label emol-search-part-label" for="<?php echo esc_attr($uid . 'emol-comptetence-' . $group['id']); ?>"><?php echo esc_html($group['name']); ?></label>
				<div class="emol-field__control">
					<select id="<?php echo esc_attr($uid . 'emol-comptetence-' . $group['id']); ?>" class="emol-select search_competences" name="emol_competence[]">
						<option value=""><?php esc_html_e('No preference', 'wp-eazymatch'); ?></option>
						<?php foreach ($group['options'] as $option) : ?>
							<option value="<?php echo esc_attr((string) $option['id']); ?>" <?php selected(in_array($option['id'], $selected, true)); ?>><?php echo esc_html($option['name']); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
		<?php endforeach; ?>

		<div class="emol-search__actions emol-submit-wrapper">
			<?php if ($reset !== '') : ?>
				<span class="emol-reset-button"><a href="<?php echo esc_url($action); ?>" class="emol-button emol-button--secondary emol-altbutton emol-button-reset"><?php echo esc_html($reset); ?></a></span>
			<?php endif; ?>
			<button type="submit" class="emol-button emol-button-search"><?php echo esc_html($button); ?></button>
		</div>
	</form>
</div>
