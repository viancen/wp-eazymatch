import { Button, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { useScreenData } from '../api';
import Screen from '../components/Screen';
import Section from '../components/Section';
import { Color, Media, SettingsContext } from '../components/fields';
import { useSiteSettings } from '../settings';

export default function Theme() {
	const settings = useSiteSettings();
	const { data, error } = useScreenData('theme');

	return (
		<SettingsContext.Provider value={settings}>
			<Screen screen="theme" intro={__('Settings for the EazyMatch Recruitment theme: primary colour and logo. They are kept when you switch themes.', 'wp-eazymatch')} loading={settings.loading || !data} error={error} dirty={settings.hasEdits} onSave={settings.save}>
				<Section title={__('Design', 'wp-eazymatch')}>
					<Color name="emol_theme_brand_color" label={__('Primary colour', 'wp-eazymatch')} help={__('Used for buttons, links and the header of the theme, and as accent colour of the forms when your theme has no primary colour.', 'wp-eazymatch')} fallback={data?.defaultColor} />
					<Media name="emol_theme_logo_id" label={__('Logo', 'wp-eazymatch')} />
				</Section>
				{data?.theme && !data.theme.active && (
					<Notice status="info" isDismissible={false} className="eazymatch-admin__notice">
						{__('The EazyMatch Recruitment theme is not active. Activate it under Appearance › Themes to use the page setup below; colour and logo are saved already.', 'wp-eazymatch')}{' '}
						{data.theme.available && <Button variant="link" href={data.theme.downloadUrl}>{__('Download theme (.zip)', 'wp-eazymatch')}</Button>}
					</Notice>
				)}
			</Screen>
		</SettingsContext.Provider>
	);
}
