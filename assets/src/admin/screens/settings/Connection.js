import { SelectControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { useScreenData } from '../../api';
import ConnectionFields, { useConnection } from '../../components/ConnectionFields';
import Screen from '../../components/Screen';
import Section from '../../components/Section';
import { SettingsContext, Text } from '../../components/fields';
import { useSiteSettings } from '../../settings';

function ConnectionForm({ screen, data, settings }) {
	const connection = useConnection(settings, data);
	const companies = data.companies || [];
	const chosen = companies.find((c) => c.id === Number(settings.values.emol_profile_company_id)) || companies.find((c) => c.main) || companies[0];
	const core = chosen?.address || {};
	const coreStreet = [core.street, [core.housenumber, core.extension].filter(Boolean).join(' ')].filter(Boolean).join(' ');

	return (
		<Screen
			screen={screen}
			intro={__('The connection with your EazyMatch environment and the details of your company.', 'wp-eazymatch')}
			dirty={connection.dirty}
			onSave={connection.save}
		>
			<ConnectionFields connection={connection} />

			<Section
				title={__('Company details', 'wp-eazymatch')}
				description={
					companies.length
						? __('These come from EazyMatch and are used for Google for Jobs, the job board feeds and the privacy statement. Fill in a field only to use something else.', 'wp-eazymatch')
						: __('Used for Google for Jobs and the job board feeds. Your EazyMatch version does not supply company details yet, so fill them in here.', 'wp-eazymatch')
				}
			>
				{companies.length > 1 && (
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={__('Branch for the website', 'wp-eazymatch')}
						value={String(chosen?.id ?? '')}
						options={companies.map((c) => ({ value: String(c.id), label: c.name + (c.main ? ` (${__('main office', 'wp-eazymatch')})` : '') }))}
						onChange={(value) => settings.set('emol_profile_company_id', parseInt(value, 10) || 0)}
					/>
				)}
				{chosen && (
					<p className="eazymatch-admin__core">
						<strong>{chosen.name}</strong>
						{[coreStreet, [core.zipcode, core.city].filter(Boolean).join(' '), chosen.email, chosen.phone].filter(Boolean).map((line) => (
							<span key={line}>{line}</span>
						))}
					</p>
				)}
				<div className="eazymatch-admin__row">
					<Text name="emol_base_address" label={__('Address', 'wp-eazymatch')} placeholder={coreStreet} />
					<Text name="emol_base_zipcode" label={__('Postcode', 'wp-eazymatch')} placeholder={core.zipcode} />
					<Text name="emol_base_city" label={__('City', 'wp-eazymatch')} placeholder={core.city} />
					<Text name="emol_base_region" label={__('Region', 'wp-eazymatch')} />
					<Text name="emol_base_country" label={__('Country code', 'wp-eazymatch')} placeholder={core.country || 'NL'} />
				</div>
			</Section>

		</Screen>
	);
}

/** Instellingen › Verbinding: de koppeling met EazyMatch en de bedrijfsgegevens. */
export default function Connection({ screen }) {
	const settings = useSiteSettings();
	const { data, error } = useScreenData('global');

	if (settings.loading || !data) {
		return <Screen screen={screen} loading error={error} />;
	}

	return (
		<SettingsContext.Provider value={settings}>
			<ConnectionForm screen={screen} data={data} settings={settings} />
		</SettingsContext.Provider>
	);
}
