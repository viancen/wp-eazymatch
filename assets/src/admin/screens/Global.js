import { Button, Notice, TextControl } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { post, screenUrl, useScreenData } from '../api';
import Screen from '../components/Screen';
import Section from '../components/Section';
import { Select, SettingsContext, Slug, Text } from '../components/fields';
import { useSiteSettings } from '../settings';

export default function Global() {
	const settings = useSiteSettings();
	const { data, setData, error } = useScreenData('global');
	const [secret, setSecret] = useState('');
	const [testing, setTesting] = useState(false);

	const save = async () => {
		if (settings.hasEdits) {
			await settings.save();
		}
		if (secret !== '') {
			const result = await post('secret', { secret });
			setSecret('');
			setData({ ...data, hasSecret: result.hasSecret });
		}
		await test();
	};

	const test = async () => {
		setTesting(true);
		try {
			const connection = await post('connection', {});
			setData((current) => ({ ...current, connection, connected: true }));
		} finally {
			setTesting(false);
		}
	};

	const flush = () => post('cache', {}, 'DELETE');

	return (
		<SettingsContext.Provider value={settings}>
			<Screen
				screen="global"
				intro={__('The connection with your EazyMatch environment and the general settings of the plugin.', 'wp-eazymatch')}
				loading={settings.loading || !data}
				error={error}
				dirty={settings.hasEdits || secret !== ''}
				onSave={save}
				actions={
					<>
						<Button variant="secondary" __next40pxDefaultSize isBusy={testing} onClick={test}>{__('Test connection', 'wp-eazymatch')}</Button>
						<Button variant="tertiary" __next40pxDefaultSize onClick={flush}>{__('Clear cache', 'wp-eazymatch')}</Button>
					</>
				}
			>
				{data?.connection && (
					<Notice status={data.connection.ok ? 'success' : 'error'} isDismissible={false} className="eazymatch-admin__notice">
						{data.connection.message}
					</Notice>
				)}

				<Section title={__('Your EazyMatch account', 'wp-eazymatch')} description={`${__('Plugin version', 'wp-eazymatch')}: ${data?.version ?? ''}`}>
					<Text name="emol_service_url" label={__('API address', 'wp-eazymatch')} help={__('Usually https://api.eazymatch.cloud', 'wp-eazymatch')} type="url" />
					<Text name="emol_instance" label={__('Instance name', 'wp-eazymatch')} />
					<Text name="emol_key" label={__('Key', 'wp-eazymatch')} />
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						type="password"
						autoComplete="new-password"
						label={__('Secret', 'wp-eazymatch')}
						help={data?.hasSecret ? __('A secret is saved. Leave empty to keep it.', 'wp-eazymatch') : __('Not set yet.', 'wp-eazymatch')}
						value={secret}
						onChange={setSecret}
					/>
					<Select
						name="emol_lang"
						label={__('Language', 'wp-eazymatch')}
						help={__('Language of the texts on the website.', 'wp-eazymatch')}
						options={[
							{ value: 'nl-NL', label: __('Dutch', 'wp-eazymatch') },
							{ value: 'en-EN', label: __('English', 'wp-eazymatch') },
						]}
					/>
				</Section>

				<Section title={__('Company address', 'wp-eazymatch')} description={__('Used for vacancies without an address (Google for Jobs and job board feeds).', 'wp-eazymatch')}>
					<div className="eazymatch-admin__row">
						<Text name="emol_base_address" label={__('Address', 'wp-eazymatch')} />
						<Text name="emol_base_zipcode" label={__('Postcode', 'wp-eazymatch')} />
						<Text name="emol_base_city" label={__('City', 'wp-eazymatch')} />
						<Text name="emol_base_region" label={__('Region', 'wp-eazymatch')} />
						<Text name="emol_base_country" label={__('Country', 'wp-eazymatch')} help={__('Two-letter code, for example NL.', 'wp-eazymatch')} />
					</div>
				</Section>

				<Section title={__('Accounts', 'wp-eazymatch')} description={__('Addresses on your website; these pages do not need to exist.', 'wp-eazymatch')}>
					<Slug name="emol_account_url" label={__('Candidate account', 'wp-eazymatch')} help={__('For example: account', 'wp-eazymatch')} />
					<Slug name="emol_logout_url" label={__('After logging out', 'wp-eazymatch')} help={__('For example: logged-out (or / for the home page)', 'wp-eazymatch')} />
					<Slug name="emol_company_account_url" label={__('Company account', 'wp-eazymatch')} help={__('For example: employer-account', 'wp-eazymatch')} />
				</Section>

				<Section title={__('Look of the forms', 'wp-eazymatch')}>
					<div className="eazymatch-admin__presets" role="radiogroup" aria-label={__('Look of the forms', 'wp-eazymatch')}>
						{(data?.presets || []).map((preset) => (
							<label key={preset.value} className={`eazymatch-admin__preset eazymatch-admin__preset--${preset.value}${settings.values.emol_form_theme === preset.value ? ' is-selected' : ''}`}>
								<input type="radio" name="emol_form_theme" value={preset.value} checked={settings.values.emol_form_theme === preset.value} onChange={() => settings.set('emol_form_theme', preset.value)} />
								<span className="eazymatch-admin__preset-preview" aria-hidden="true" />
								<strong>{preset.label}</strong>
								<span>{preset.hint}</span>
							</label>
						))}
					</div>
					<p>
						<a href={screenUrl('styling')}>{__('Own CSS and HTML options are under Styling.', 'wp-eazymatch')}</a>
					</p>
				</Section>

				{data?.theme?.available && (
					<Section title={__('Recruitment website theme', 'wp-eazymatch')}>
						<p>{__('Download the ready-made EazyMatch Recruitment theme: a modern vacancy website with a home page, search, overview, detail and application pages. Its setup assistant creates and links the EazyMatch pages.', 'wp-eazymatch')}</p>
						<p>
							<Button variant="secondary" href={data.theme.downloadUrl} icon="download">{__('Download theme (.zip)', 'wp-eazymatch')}</Button>
						</p>
						<p className="description">{__('Then install it via Appearance › Themes › Add New › Upload Theme.', 'wp-eazymatch')}</p>
					</Section>
				)}
			</Screen>
		</SettingsContext.Provider>
	);
}
