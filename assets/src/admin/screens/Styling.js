import { __ } from '@wordpress/i18n';
import Screen from '../components/Screen';
import Section from '../components/Section';
import { SettingsContext, Textarea, Toggle } from '../components/fields';
import { useSiteSettings } from '../settings';

export default function Styling() {
	const settings = useSiteSettings();

	return (
		<SettingsContext.Provider value={settings}>
			<Screen screen="styling" intro={__('Fine-tune the look on top of the chosen form style (Connection › Look of the forms).', 'wp-eazymatch')} loading={settings.loading} dirty={settings.hasEdits} onSave={settings.save}>
				<Section title={__('Content', 'wp-eazymatch')}>
					<Toggle name="emol_strip_html" label={__('Remove HTML from vacancy and profile texts', 'wp-eazymatch')} help={__('Shows the texts as plain paragraphs, without the formatting from EazyMatch.', 'wp-eazymatch')} />
				</Section>
				<Section title={__('Own CSS', 'wp-eazymatch')} description={__('Loaded after the plugin styles. Tip: the design tokens (for example --emol-accent, --emol-radius, --emol-font) change everything at once.', 'wp-eazymatch')}>
					<Textarea name="emol_stylesheet" label={__('CSS', 'wp-eazymatch')} rows={20} code />
					<pre className="eazymatch-admin__example">{`.emol {\n\t--emol-accent: #0a7c5a;\n\t--emol-radius: 0.25rem;\n}`}</pre>
				</Section>
			</Screen>
		</SettingsContext.Provider>
	);
}
