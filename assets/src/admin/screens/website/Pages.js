import { __ } from '@wordpress/i18n';
import { useScreenData } from '../../api';
import PagesManager from '../../components/PagesManager';
import Screen from '../../components/Screen';
import Section from '../../components/Section';
import { Select, SettingsContext } from '../../components/fields';
import { useSiteSettings } from '../../settings';

export default function Pages({ screen }) {
	const settings = useSiteSettings();
	const { data, setData, error } = useScreenData('pages');

	return (
		<SettingsContext.Provider value={settings}>
			<Screen
				screen={screen}
				intro={__('Every EazyMatch function is a normal WordPress page with the EazyMatch block. Addresses below it (a vacancy, the account screens) follow the page automatically.', 'wp-eazymatch')}
				loading={settings.loading || !data}
				error={error}
				dirty={settings.hasEdits}
				onSave={settings.save}
			>
				<Section>
					<PagesManager data={data} onChange={setData} />
				</Section>
				<Section title={__('After logging out', 'wp-eazymatch')}>
					<Select name="emol_logout_url" label={__('Page after logging out', 'wp-eazymatch')} options={(data?.logoutOptions || []).map((o) => ({ ...o, value: o.value === '' ? '/' : o.value }))} />
				</Section>
			</Screen>
		</SettingsContext.Provider>
	);
}
