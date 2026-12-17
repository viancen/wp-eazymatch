import { __ } from '@wordpress/i18n';
import Screen from '../../components/Screen';
import Section from '../../components/Section';
import { SettingsContext, Textarea, TriState } from '../../components/fields';
import { useSiteSettings } from '../../settings';

const companyFields = () => [
	['emol_frm_com_cname', __('Company name', 'wp-eazymatch')],
	['emol_frm_com_name', __('First name / last name (combined)', 'wp-eazymatch')],
	['emol_frm_com_firstname', __('First name', 'wp-eazymatch')],
	['emol_frm_com_middlename', __('Middle name', 'wp-eazymatch')],
	['emol_frm_com_lastname', __('Last name', 'wp-eazymatch')],
	['emol_frm_com_addr', __('Address (combined)', 'wp-eazymatch')],
	['emol_frm_com_street', __('Street', 'wp-eazymatch')],
	['emol_frm_com_housenumber', __('House number', 'wp-eazymatch')],
	['emol_frm_com_extension', __('Addition', 'wp-eazymatch')],
	['emol_frm_com_zipcode', __('Postcode', 'wp-eazymatch')],
	['emol_frm_com_city', __('City', 'wp-eazymatch')],
	['emol_frm_com_phone', __('Phone number', 'wp-eazymatch')],
	['emol_frm_com_email', __('Email address', 'wp-eazymatch')],
	['emol_frm_com_dept', __('Department', 'wp-eazymatch')],
	['emol_frm_com_coc', __('Chamber of Commerce number', 'wp-eazymatch')],
	['emol_frm_com_job', __('Vacancy (position and document)', 'wp-eazymatch')],
	['emol_frm_com_logo', __('Company logo', 'wp-eazymatch')],
];
/** Formulieren › Bedrijven: inschrijving van werkgevers en aanvragen voor een kandidaat. */
export default function Company({ screen }) {
	const settings = useSiteSettings();

	return (
		<SettingsContext.Provider value={settings}>
			<Screen screen={screen} intro={__('Which fields companies fill in when they register or request a candidate. The form is protected with ALTCHA and a honeypot.', 'wp-eazymatch')} loading={settings.loading} dirty={settings.hasEdits} onSave={settings.save}>
				<Section title={__('Company form', 'wp-eazymatch')}>
					<div className="eazymatch-admin__grid">
						{companyFields().map(([name, label]) => <TriState key={name} name={name} label={label} />)}
					</div>
					<Textarea name="emol_frm_com_contactvia" label={__('"How did you find us?" options', 'wp-eazymatch')} help={__('Options separated by commas. Empty: the question is not asked.', 'wp-eazymatch')} />
				</Section>
				<Section title={__('After sending', 'wp-eazymatch')}>
					<Textarea name="emol_react_success" label={__('Message after a request or registration', 'wp-eazymatch')} />
				</Section>
			</Screen>
		</SettingsContext.Provider>
	);
}
