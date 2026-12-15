import { __ } from '@wordpress/i18n';
import Screen from '../components/Screen';
import Section from '../components/Section';
import { RichText, SettingsContext, Text } from '../components/fields';
import { useSiteSettings } from '../settings';

export default function Avg() {
	const settings = useSiteSettings();

	return (
		<SettingsContext.Provider value={settings}>
			<Screen screen="avg" intro={__('The privacy statement applicants agree to. {avg_name}, {avg_email} and {avg_phone} are replaced by the details below.', 'wp-eazymatch')} loading={settings.loading} dirty={settings.hasEdits} onSave={settings.save}>
				<Section title={__('Responsible person', 'wp-eazymatch')}>
					<div className="eazymatch-admin__row">
						<Text name="emol_frm_avg_name" label={__('Name', 'wp-eazymatch')} />
						<Text name="emol_frm_avg_email" label={__('Email address', 'wp-eazymatch')} type="email" />
						<Text name="emol_frm_avg_phone" label={__('Phone number', 'wp-eazymatch')} type="tel" />
					</div>
				</Section>
				<Section title={__('Privacy statement', 'wp-eazymatch')} description={__('Empty: the standard statement is used.', 'wp-eazymatch')}>
					<RichText name="emol_frm_avg" label={__('Text', 'wp-eazymatch')} />
				</Section>
			</Screen>
		</SettingsContext.Provider>
	);
}
