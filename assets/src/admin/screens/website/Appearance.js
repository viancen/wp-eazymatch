import { __ } from '@wordpress/i18n';
import { useScreenData } from '../../api';
import Screen from '../../components/Screen';
import Section from '../../components/Section';
import ThemeManager from '../../components/ThemeManager';
import { Color, Media, SettingsContext, Textarea, Toggle } from '../../components/fields';
import { useSiteSettings } from '../../settings';

/** Website › Uiterlijk: thema, merkkleur en logo, de stijl van de formulieren en eigen CSS. */
export default function Appearance({ screen }) {
	const settings = useSiteSettings();
	const { data, setData, error } = useScreenData('appearance');

	return (
		<SettingsContext.Provider value={settings}>
			<Screen screen={screen} intro={__('The look of the vacancies and forms on your website.', 'wp-eazymatch')} loading={settings.loading || !data} error={error} dirty={settings.hasEdits} onSave={settings.save}>
				<Section title={__('Design', 'wp-eazymatch')} description={__('Kept when you switch themes.', 'wp-eazymatch')}>
					<Color name="emol_theme_brand_color" label={__('Primary colour', 'wp-eazymatch')} help={__('Used for buttons, links and the header of the theme, and as accent colour of the forms when your theme has no primary colour.', 'wp-eazymatch')} fallback={data?.defaultColor} />
					<Media name="emol_theme_logo_id" label={__('Logo', 'wp-eazymatch')} />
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
					<Toggle name="emol_strip_html" label={__('Remove HTML from vacancy and profile texts', 'wp-eazymatch')} help={__('Shows the texts as plain paragraphs, without the formatting from EazyMatch.', 'wp-eazymatch')} />
				</Section>

				<Section title={__('EazyMatch Recruitment theme', 'wp-eazymatch')} description={__('Optional: install the theme with one click. Your own theme works too; the EazyMatch pages follow its look.', 'wp-eazymatch')}>
					<ThemeManager theme={data?.theme} onChange={(theme) => setData({ ...data, theme })} />
				</Section>

				<Section title={__('Own CSS', 'wp-eazymatch')} description={__('Loaded after the plugin styles. Tip: the design tokens (for example --emol-accent, --emol-radius, --emol-font) change everything at once.', 'wp-eazymatch')}>
					<Textarea name="emol_stylesheet" label={__('CSS', 'wp-eazymatch')} rows={20} code />
					<pre className="eazymatch-admin__example">{`.emol {\n\t--emol-accent: #0a7c5a;\n\t--emol-radius: 0.25rem;\n}`}</pre>
				</Section>
			</Screen>
		</SettingsContext.Provider>
	);
}
