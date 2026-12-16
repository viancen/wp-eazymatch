import { __ } from '@wordpress/i18n';
import { useScreenData } from '../api';
import Screen from '../components/Screen';
import Section from '../components/Section';
import ThemeManager from '../components/ThemeManager';
import { Color, Media, SettingsContext } from '../components/fields';
import { useSiteSettings } from '../settings';

export default function Theme() {
	const settings = useSiteSettings();
	const { data, setData, error } = useScreenData('theme');

	return (
		<SettingsContext.Provider value={settings}>
			<Screen screen="theme" intro={__('The EazyMatch Recruitment theme: install it with one click, and set its colour and logo.', 'wp-eazymatch')} loading={settings.loading || !data} error={error} dirty={settings.hasEdits} onSave={settings.save}>
				<Section title={__('Theme', 'wp-eazymatch')}>
					<ThemeManager theme={data?.theme} onChange={(theme) => setData({ ...data, theme })} />
				</Section>
				<Section title={__('Design', 'wp-eazymatch')} description={__('Kept when you switch themes.', 'wp-eazymatch')}>
					<Color name="emol_theme_brand_color" label={__('Primary colour', 'wp-eazymatch')} help={__('Used for buttons, links and the header of the theme, and as accent colour of the forms when your theme has no primary colour.', 'wp-eazymatch')} fallback={data?.defaultColor} />
					<Media name="emol_theme_logo_id" label={__('Logo', 'wp-eazymatch')} />
				</Section>
			</Screen>
		</SettingsContext.Provider>
	);
}
