<?php
/**
 * Bedrijfsgegevens van de ingelogde contactpersoon. Opslaan stuurt een wijzigingsverzoek naar EazyMatch.
 *
 * @var array<string, mixed>  $company
 * @var array<string, string> $sizes
 * @var array<string, string> $branches
 * @var bool                  $pending
 * @var bool                  $saved
 * @var array<string, string> $errors
 * @var string                $token
 * @var list<array<string, mixed>> $menu
 * @var string                $accept
 */

use EazyMatch\WordPress\View\View;

defined('ABSPATH') || exit;

$address = is_array($company['Preferedaddress'] ?? null) ? $company['Preferedaddress'] : [];
$email = is_array($company['Preferedemailaddress'] ?? null) ? $company['Preferedemailaddress'] : [];
$phone = is_array($company['Preferedphonenumber'] ?? null) ? $company['Preferedphonenumber'] : [];
$logo = ! empty($company['Logo']['content']) ? 'data:image/png;base64,' . preg_replace('/[^A-Za-z0-9+\/=]/', '', (string) $company['Logo']['content']) : null;
$v = static fn (array $source, string $key): string => (string) ($source[$key] ?? '');
?>
<div class="emol emol-account emol-account--company">
	<?php echo View::render('account/company-menu', ['menu' => $menu]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<?php if ($saved) : ?>
		<p class="emol-notice emol-notice--success" role="status"><?php esc_html_e('Your changes have been sent to us for approval. It may take a little while before they are processed.', 'wp-eazymatch'); ?></p>
	<?php elseif ($pending) : ?>
		<p class="emol-notice emol-notice--info emol-account-message"><?php esc_html_e('Note: your changes have not been processed yet. You see the changed details below.', 'wp-eazymatch'); ?></p>
	<?php endif; ?>
	<?php foreach ($errors as $message) : ?>
		<p class="emol-notice emol-notice--error" role="alert"><?php echo esc_html($message); ?></p>
	<?php endforeach; ?>

	<div id="emol-form-companyaccount" class="emol-form-div">
		<form method="post" id="emol-account-naw-form" class="emol-form__form" enctype="multipart/form-data">
			<input type="hidden" name="save" value="1" />
			<input type="hidden" name="emol_token" value="<?php echo esc_attr($token); ?>" />

			<div class="emol-field" id="emol-companyname-row">
				<label class="emol-field__label" for="name"><?php esc_html_e('Company name', 'wp-eazymatch'); ?></label>
				<input class="emol-input emol-text-input" type="text" name="name" id="name" value="<?php echo esc_attr($v($company, 'name')); ?>" autocomplete="organization" />
			</div>

			<fieldset class="emol-fieldset" id="emol-address-row">
				<legend class="emol-field__label"><?php esc_html_e('Address', 'wp-eazymatch'); ?></legend>
				<input type="hidden" name="address[1][id]" value="<?php echo esc_attr($v($address, 'id')); ?>" />
				<div class="emol-fieldset__fields">
					<div class="emol-field"><label class="emol-field__label" for="emol-address"><?php esc_html_e('Street', 'wp-eazymatch'); ?></label><input class="emol-input" type="text" name="address[1][street]" id="emol-address" value="<?php echo esc_attr($v($address, 'street')); ?>" autocomplete="address-line1" /></div>
					<div class="emol-field emol-field--small"><label class="emol-field__label" for="emol-housenumber"><?php esc_html_e('House number', 'wp-eazymatch'); ?></label><input class="emol-input" type="text" name="address[1][housenumber]" id="emol-housenumber" value="<?php echo esc_attr($v($address, 'housenumber')); ?>" /></div>
					<div class="emol-field emol-field--small"><label class="emol-field__label" for="emol-extension"><?php esc_html_e('Addition', 'wp-eazymatch'); ?></label><input class="emol-input" type="text" name="address[1][extension]" id="emol-extension" value="<?php echo esc_attr($v($address, 'extension')); ?>" /></div>
					<div class="emol-field emol-field--small"><label class="emol-field__label" for="emol-zipcode"><?php esc_html_e('Postcode', 'wp-eazymatch'); ?></label><input class="emol-input" type="text" name="address[1][zipcode]" id="emol-zipcode" value="<?php echo esc_attr($v($address, 'zipcode')); ?>" autocomplete="postal-code" /></div>
					<div class="emol-field"><label class="emol-field__label" for="emol-city"><?php esc_html_e('City', 'wp-eazymatch'); ?></label><input class="emol-input" type="text" name="address[1][city]" id="emol-city" value="<?php echo esc_attr($v($address, 'city')); ?>" autocomplete="address-level2" /></div>
				</div>
			</fieldset>

			<div class="emol-field" id="emol-phone-row">
				<input type="hidden" name="phonenumber[id]" value="<?php echo esc_attr($v($phone, 'id')); ?>" />
				<label class="emol-field__label" for="emol-phonenumber"><?php esc_html_e('Phone number', 'wp-eazymatch'); ?></label>
				<input class="emol-input" type="tel" name="phonenumber[phonenumber]" id="emol-phonenumber" value="<?php echo esc_attr($v($phone, 'phonenumber')); ?>" autocomplete="tel" />
			</div>
			<div class="emol-field" id="emol-email-row">
				<input type="hidden" name="email[id]" value="<?php echo esc_attr($v($email, 'id')); ?>" />
				<label class="emol-field__label" for="emol-email"><?php esc_html_e('Email address', 'wp-eazymatch'); ?></label>
				<input class="emol-input" type="email" name="email[email]" id="emol-email" value="<?php echo esc_attr($v($email, 'email')); ?>" autocomplete="email" />
			</div>
			<div class="emol-field" id="emol-coc-row">
				<label class="emol-field__label" for="emol-coc"><?php esc_html_e('Chamber of Commerce number', 'wp-eazymatch'); ?></label>
				<input class="emol-input" type="text" name="coc" id="emol-coc" value="<?php echo esc_attr($v($company, 'coc')); ?>" inputmode="numeric" />
			</div>
			<div class="emol-field" id="emol-branche-row">
				<label class="emol-field__label" for="emol-branche"><?php esc_html_e('Line of business', 'wp-eazymatch'); ?></label>
				<select class="emol-select" name="branche_id" id="emol-branche">
					<?php foreach ($branches as $id => $label) : ?>
						<option value="<?php echo esc_attr((string) $id); ?>" <?php selected((string) ($company['branche_id'] ?? ''), (string) $id); ?>><?php echo esc_html($label); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="emol-field" id="emol-companysize-row">
				<label class="emol-field__label" for="emol-companysize"><?php esc_html_e('Company size', 'wp-eazymatch'); ?></label>
				<select class="emol-select" name="companysize_id" id="emol-companysize">
					<?php foreach ($sizes as $id => $label) : ?>
						<option value="<?php echo esc_attr((string) $id); ?>" <?php selected((string) ($company['companysize_id'] ?? ''), (string) $id); ?>><?php echo esc_html($label); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="emol-field" id="emol-profile-row">
				<label class="emol-field__label" for="emol-profile"><?php esc_html_e('Company profile', 'wp-eazymatch'); ?></label>
				<textarea class="emol-input emol-textarea" name="profile" id="emol-profile" rows="6"><?php echo esc_textarea(wp_strip_all_tags($v($company, 'profile'))); ?></textarea>
			</div>
			<div class="emol-field" id="emol-logo-row">
				<label class="emol-field__label" for="emol-logo"><?php esc_html_e('Company logo (at least 200px wide)', 'wp-eazymatch'); ?></label>
				<?php if ($logo !== null) : ?><img class="emol-account__picture" src="<?php echo esc_url($logo, ['data']); ?>" alt="" width="100" /><?php endif; ?>
				<input class="emol-input emol-file" type="file" name="logo" id="emol-logo" accept="<?php echo esc_attr($accept); ?>" />
			</div>
			<div class="emol-submit-wrapper">
				<button type="submit" class="emol-button emol-button-submit emol-button-editcompany"><?php esc_html_e('Save', 'wp-eazymatch'); ?></button>
			</div>
		</form>
	</div>
</div>
