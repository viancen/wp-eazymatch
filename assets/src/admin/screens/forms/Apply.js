import { Button, SelectControl, TextControl } from '@wordpress/components';
import { useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { post, screenUrl, useScreenData } from '../../api';
import CompetenceSelect from '../../components/CompetenceSelect';
import Screen from '../../components/Screen';
import Section from '../../components/Section';
import useDraft from '../../components/useDraft';
import { SettingsContext, Text, Textarea, Toggle, TriState } from '../../components/fields';
import { useSiteSettings } from '../../settings';

const applyFields = () => [
	['emol_frm_app_name', __('First name / last name (combined)', 'wp-eazymatch')],
	['emol_frm_app_firstname', __('First name', 'wp-eazymatch')],
	['emol_frm_app_middlename', __('Middle name', 'wp-eazymatch')],
	['emol_frm_app_lastname', __('Last name', 'wp-eazymatch')],
	['emol_frm_app_address', __('Address (combined)', 'wp-eazymatch')],
	['emol_frm_app_street', __('Street', 'wp-eazymatch')],
	['emol_frm_app_housenr', __('House number', 'wp-eazymatch')],
	['emol_frm_app_extension', __('Addition', 'wp-eazymatch')],
	['emol_frm_app_zipcode', __('Postcode', 'wp-eazymatch')],
	['emol_frm_app_city', __('City', 'wp-eazymatch')],
	['emol_frm_app_country', __('Country', 'wp-eazymatch')],
	['emol_frm_app_birthdate', __('Date of birth', 'wp-eazymatch')],
	['emol_frm_app_ssn', __('Citizen service number (BSN)', 'wp-eazymatch')],
	['emol_frm_app_maritalstatus', __('Marital status', 'wp-eazymatch')],
	['emol_frm_app_nationality', __('Nationality', 'wp-eazymatch')],
	['emol_frm_app_title', __('Job title', 'wp-eazymatch')],
	['emol_frm_app_cv', __('CV', 'wp-eazymatch')],
	['emol_frm_app_photo', __('Photo', 'wp-eazymatch')],
	['emol_frm_app_email', __('Email address', 'wp-eazymatch')],
	['emol_frm_app_phone', __('Phone number', 'wp-eazymatch')],
	['emol_frm_app_phone2', __('Second phone number', 'wp-eazymatch')],
	['emol_frm_app_managercompany', __('Branch', 'wp-eazymatch')],
	['emol_frm_app_password', __('Password (creates an account)', 'wp-eazymatch')],
	['emol_frm_app_schoolingtype_id', __('Highest level of education', 'wp-eazymatch')],
	['emol_frm_app_availablehours', __('Hours available per week', 'wp-eazymatch')],
	['emol_frm_app_salary', __('Desired salary', 'wp-eazymatch')],
	['emol_frm_app_searchlocation', __('Preferred work area', 'wp-eazymatch')],
	['emol_frm_app_motivation', __('Motivation', 'wp-eazymatch')],
];


/** Formulieren › Solliciteren: velden, matchprofielvragen en wat er na het solliciteren gebeurt. */
export default function Apply({ screen }) {
	const settings = useSiteSettings();
	const { data, error } = useScreenData('forms');
	const source = useMemo(() => data && { applyCompetences: data.applyCompetences || [] }, [data]);
	const [draft, update, dirty, saved] = useDraft(source);
	const rows = draft?.applyCompetences || [];
	const setRow = (index, patch) => update({ applyCompetences: rows.map((row, i) => (i === index ? { ...row, ...patch } : row)) });

	const save = async () => {
		if (settings.hasEdits) {
			await settings.save();
		}
		if (dirty) {
			await post('forms', draft);
			saved();
		}
	};

	return (
		<SettingsContext.Provider value={settings}>
			<Screen screen={screen} intro={__('Which fields the application form asks for and what happens after applying. The form is protected with ALTCHA (no Google keys needed) and a honeypot.', 'wp-eazymatch')} loading={settings.loading || !data} error={error} dirty={settings.hasEdits || dirty} onSave={save}>
				<Section title={__('Application form', 'wp-eazymatch')}>
					<div className="eazymatch-admin__grid">
						{applyFields().map(([name, label]) => <TriState key={name} name={name} label={label} />)}
					</div>
					<Textarea name="emol_frm_app_contactvia" label={__('"How did you find us?" options', 'wp-eazymatch')} help={__('Options separated by commas. Empty: the question is not asked.', 'wp-eazymatch')} />
					<Textarea name="emol_warning_already_applyed" label={__('Warning when someone has already applied', 'wp-eazymatch')} />
					<p><a href={screenUrl('forms/privacy')}>{__('The privacy statement is under Privacy (GDPR).', 'wp-eazymatch')}</a></p>
				</Section>

				<Section title={__('Match profile questions', 'wp-eazymatch')} description={__('Extra questions in the application form, from your match profile.', 'wp-eazymatch')}>
					{rows.map((row, index) => (
						<div className="eazymatch-admin__row eazymatch-admin__row--removable" key={index}>
							<CompetenceSelect label={__('Characteristic group', 'wp-eazymatch')} competences={data?.competences} value={row.competence_id} onChange={(value) => setRow(index, { competence_id: value })} />
							<TextControl __next40pxDefaultSize __nextHasNoMarginBottom label={__('Question', 'wp-eazymatch')} value={row.label ?? ''} onChange={(value) => setRow(index, { label: value })} />
							<SelectControl __next40pxDefaultSize __nextHasNoMarginBottom label={__('Shown as', 'wp-eazymatch')} value={row.formelement || 'selectbox'} options={[{ value: 'selectbox', label: __('Drop-down list', 'wp-eazymatch') }, { value: 'checkbox', label: __('Checkboxes', 'wp-eazymatch') }]} onChange={(value) => setRow(index, { formelement: value })} />
							<SelectControl __next40pxDefaultSize __nextHasNoMarginBottom label={__('Required', 'wp-eazymatch')} value={row.required || 'yes'} options={[{ value: 'yes', label: __('Yes', 'wp-eazymatch') }, { value: 'no', label: __('No', 'wp-eazymatch') }]} onChange={(value) => setRow(index, { required: value })} />
							<Button icon="no-alt" label={__('Remove', 'wp-eazymatch')} isDestructive onClick={() => update({ applyCompetences: rows.filter((_, i) => i !== index) })} />
						</div>
					))}
					<Button variant="secondary" disabled={!data?.connected} onClick={() => update({ applyCompetences: [...rows, { label: '', competence_id: '', formelement: 'selectbox', required: 'yes' }] })}>{__('Add question', 'wp-eazymatch')}</Button>
				</Section>

				<Section title={__('After applying', 'wp-eazymatch')}>
					<Toggle name="emol_apply_process_directly" label={__('Add applicants directly as candidates', 'wp-eazymatch')} help={__('Off: applications arrive as web registrations for review.', 'wp-eazymatch')} />
					<Textarea name="emol_apply_success" label={__('Message after applying', 'wp-eazymatch')} />
				</Section>

				<Section title={__('Apply by email', 'wp-eazymatch')} description={__('An extra button on the vacancy page that opens an email. Empty: no button.', 'wp-eazymatch')}>
					<div className="eazymatch-admin__row">
						<Text name="emol_apply_email" label={__('Apply by email (address)', 'wp-eazymatch')} type="email" />
						<Text name="emol_apply_email_text" label={__('Text of the email button', 'wp-eazymatch')} />
					</div>
				</Section>
			</Screen>
		</SettingsContext.Provider>
	);
}
