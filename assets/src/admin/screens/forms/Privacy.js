import { __ } from '@wordpress/i18n';
import { useScreenData } from '../../api';
import Screen from '../../components/Screen';
import Section from '../../components/Section';
import { RichText, SettingsContext, Text } from '../../components/fields';
import { useSiteSettings } from '../../settings';

export default function Privacy({ screen }) {
	const settings = useSiteSettings();
	const { data } = useScreenData('avg');
	const core = data?.contact || {};

	return (
		<SettingsContext.Provider value={settings}>
			<Screen screen={screen} intro={__('The privacy statement applicants agree to. {avg_name}, {avg_email} and {avg_phone} are replaced by the details below.', 'wp-eazymatch')} loading={settings.loading || !data} dirty={settings.hasEdits} onSave={settings.save}>
				<Section title={__('Responsible person', 'wp-eazymatch')} description={core.name ? __('Taken from the company details in EazyMatch. Fill in a field only to use something else.', 'wp-eazymatch') : undefined}>
					<div className="eazymatch-admin__row">
						<Text name="emol_frm_avg_name" label={__('Name', 'wp-eazymatch')} placeholder={core.name} />
						<Text name="emol_frm_avg_email" label={__('Email address', 'wp-eazymatch')} type="email" placeholder={core.email} />
						<Text name="emol_frm_avg_phone" label={__('Phone number', 'wp-eazymatch')} type="tel" placeholder={core.phone} />
					</div>
				</Section>
				<Section title={__('Privacy statement', 'wp-eazymatch')} description={__('Empty: the form does not ask for consent.', 'wp-eazymatch')}>
					<RichText name="emol_frm_avg" label={__('Text', 'wp-eazymatch')} />
				</Section>
			</Screen>
		</SettingsContext.Provider>
	);
}
