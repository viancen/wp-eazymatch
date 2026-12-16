import { Button, CheckboxControl, Notice } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';
import { post } from '../api';

/** Het meegeleverde thema installeren, activeren en bijwerken, met één knop. */
export default function ThemeManager({ theme, onChange }) {
	const [busy, setBusy] = useState(null);
	const [frontPage, setFrontPage] = useState(true);
	const { createSuccessNotice, createErrorNotice } = useDispatch(noticesStore);

	if (!theme?.available) {
		return null;
	}

	const run = async (key, path, data, message) => {
		setBusy(key);
		try {
			const result = await post(path, data);
			onChange(result.theme);
			createSuccessNotice(typeof message === 'function' ? message(result) : message, { type: 'snackbar' });
		} catch (e) {
			createErrorNotice(e?.message || __('Something went wrong.', 'wp-eazymatch'), { type: 'snackbar' });
		} finally {
			setBusy(null);
		}
	};

	const activated = (result) => {
		const extra = [];
		if (result.done?.menu) extra.push(__('main menu created', 'wp-eazymatch'));
		if (result.done?.logo) extra.push(__('logo taken from EazyMatch', 'wp-eazymatch'));
		if (result.done?.frontPage) extra.push(__('home page set', 'wp-eazymatch'));
		return extra.length ? sprintf(/* translators: %s: list of what was done */ __('Theme activated: %s.', 'wp-eazymatch'), extra.join(', ')) : __('Theme activated.', 'wp-eazymatch');
	};

	return (
		<div className="eazymatch-admin__theme">
			<p>
				{__('EazyMatch Recruitment is a ready-made vacancy website: a home page with search, overview, vacancy and application pages, in your colour and with your logo.', 'wp-eazymatch')}
			</p>

			{theme.updateBlocked && (
				<Notice status="warning" isDismissible={false} className="eazymatch-admin__notice">
					{__('A newer version of the theme is included, but files of the installed theme have been changed. Updating replaces those changes.', 'wp-eazymatch')}{' '}
					<Button variant="link" href={theme.forceUpdateUrl}>{__('Update anyway', 'wp-eazymatch')}</Button>
				</Notice>
			)}

			<dl className="eazymatch-admin__facts">
				<dt>{__('Status', 'wp-eazymatch')}</dt>
				<dd>
					{theme.active
						? theme.child
							? __('Active (as a child theme)', 'wp-eazymatch')
							: __('Active', 'wp-eazymatch')
						: theme.installed
							? __('Installed, not active', 'wp-eazymatch')
							: __('Not installed', 'wp-eazymatch')}
				</dd>
				<dt>{__('Version', 'wp-eazymatch')}</dt>
				<dd>{theme.installed ? `${theme.installedVersion}${theme.installedVersion !== theme.bundledVersion ? ` → ${theme.bundledVersion}` : ''}` : theme.bundledVersion}</dd>
			</dl>

			{!theme.active && (
				<>
					{theme.canInstall ? (
						<div className="eazymatch-admin__theme-actions">
							<CheckboxControl __nextHasNoMarginBottom label={__('Also use the theme home page (hero with search) as the front page', 'wp-eazymatch')} checked={frontPage} onChange={setFrontPage} />
							<Button variant="primary" __next40pxDefaultSize isBusy={busy === 'activate'} disabled={busy !== null} onClick={() => run('activate', 'theme/activate', { frontPage }, activated)}>
								{theme.installed ? __('Activate theme', 'wp-eazymatch') : __('Install and activate theme', 'wp-eazymatch')}
							</Button>
							{!theme.installed && (
								<Button variant="secondary" __next40pxDefaultSize isBusy={busy === 'install'} disabled={busy !== null} onClick={() => run('install', 'theme/install', {}, __('Theme installed.', 'wp-eazymatch'))}>
									{__('Only install', 'wp-eazymatch')}
								</Button>
							)}
						</div>
					) : (
						<Notice status="info" isDismissible={false} className="eazymatch-admin__notice">
							{__('WordPress cannot install themes itself on this server. Download the theme and upload it via Appearance › Themes › Add New.', 'wp-eazymatch')}{' '}
							<Button variant="link" href={theme.downloadUrl}>{__('Download theme (.zip)', 'wp-eazymatch')}</Button>
						</Notice>
					)}
					<p className="description">{__('Activating only adds a main menu, logo and home page when your site has none yet. The theme is updated together with the plugin, unless you changed its files.', 'wp-eazymatch')}</p>
				</>
			)}

			{theme.active && (
				<div className="eazymatch-admin__theme-actions">
					<Button variant="secondary" href={theme.customizeUrl}>{__('Customise the theme', 'wp-eazymatch')}</Button>
					{theme.coreLogo && (
						<Button variant="tertiary" isBusy={busy === 'logo'} disabled={busy !== null} onClick={() => run('logo', 'theme/logo', {}, __('Logo taken from EazyMatch.', 'wp-eazymatch'))}>
							{theme.hasLogo ? __('Replace logo with the one from EazyMatch', 'wp-eazymatch') : __('Use the logo from EazyMatch', 'wp-eazymatch')}
						</Button>
					)}
				</div>
			)}
		</div>
	);
}
