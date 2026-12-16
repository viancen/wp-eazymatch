import { Button, CheckboxControl, TextControl } from '@wordpress/components';
import { useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { post, screenUrl, useScreenData } from '../api';
import CompetenceSelect from '../components/CompetenceSelect';
import Screen from '../components/Screen';
import Section from '../components/Section';
import Tree from '../components/Tree';
import useDraft from '../components/useDraft';
import { NumberField, SettingsContext, Text, Textarea, Toggle } from '../components/fields';
import { useSiteSettings } from '../settings';

export default function Job() {
	const settings = useSiteSettings();
	const { data, error } = useScreenData('job');
	const source = useMemo(
		() =>
			data && {
				searchCompetence: data.searchCompetence,
				texts: data.texts,
				textDisplay: data.textDisplay,
				descriptionDisplay: data.descriptionDisplay,
				filter: data.filter,
			},
		[data]
	);
	const [draft, update, dirty, saved] = useDraft(source);

	const save = async () => {
		if (settings.hasEdits) {
			await settings.save();
		}
		if (dirty) {
			// Alle tekstblokken expliciet meesturen, ook de nog niet aangeraakte (met hun standaard).
			const textDisplay = {};
			(data.jobTexts || []).forEach(({ label }) => {
				const flags = draft.textDisplay?.[label];
				textDisplay[label] = flags ? { detail: flags.detail ? 1 : 0, list: flags.list ? 1 : 0 } : { detail: 1, list: 0 };
			});
			await post('job', { ...draft, textDisplay });
			saved();
		}
	};

	const rows = draft?.searchCompetence || [];
	const setRow = (index, patch) => update({ searchCompetence: rows.map((row, i) => (i === index ? { ...row, ...patch } : row)) });
	const flag = (label, context, on) => update({ textDisplay: { ...draft.textDisplay, [label]: { ...(draft.textDisplay?.[label] || {}), [context]: on ? 1 : 0 } } });

	return (
		<SettingsContext.Provider value={settings}>
			<Screen
				screen="job"
				intro={__('Where vacancies appear on your website and what visitors see.', 'wp-eazymatch')}
				loading={settings.loading || !data}
				error={error}
				dirty={settings.hasEdits || dirty}
				onSave={save}
				needsConnection
				connected={data?.connected}
			>
				<Section title={__('Pages', 'wp-eazymatch')}>
					<p>
						{__('The vacancy overview, vacancy, application and thank-you pages are managed under Pages.', 'wp-eazymatch')} <a href={screenUrl('pages')}>{__('Go to Pages', 'wp-eazymatch')}</a>
					</p>
				</Section>

				<Section title={__('Search results', 'wp-eazymatch')}>
					<div className="eazymatch-admin__toggles">
						<Toggle name="emol_job_search_logo" label={__('Company logos', 'wp-eazymatch')} />
						<Toggle name="emol_job_search_date" label={__('Publication date', 'wp-eazymatch')} />
						<Toggle name="emol_job_search_startdate" label={__('Start date', 'wp-eazymatch')} />
						<Toggle name="emol_job_search_enddate" label={__('End date', 'wp-eazymatch')} />
						<Toggle name="emol_job_search_hours" label={__('Hours', 'wp-eazymatch')} />
						<Toggle name="emol_job_search_region" label={__('Region', 'wp-eazymatch')} />
						<Toggle name="emol_job_search_city" label={__('City', 'wp-eazymatch')} />
					</div>
					<NumberField name="emol_job_amount_pp" label={__('Results per page', 'wp-eazymatch')} />
					<Text name="emol_job_header" label={__('Vacancy heading', 'wp-eazymatch')} help={__('Text before the vacancy title in the browser tab and search engines.', 'wp-eazymatch')} />
					<Textarea name="emol_job_no_result" label={__('Message when nothing is found', 'wp-eazymatch')} />
					<Textarea name="emol_job_competence_exclude" rows={2} label={__('Do not show these match profile items', 'wp-eazymatch')} help={__('Names or IDs, separated by commas.', 'wp-eazymatch')} />
				</Section>

				<Section title={__('Search form', 'wp-eazymatch')} description={__('Characteristics visitors can filter on, each as its own list. Empty: all groups.', 'wp-eazymatch')}>
					{rows.map((row, index) => (
						<div className="eazymatch-admin__row eazymatch-admin__row--removable" key={index}>
							<CompetenceSelect label={__('Characteristic group', 'wp-eazymatch')} competences={data?.competences} value={row.competence_id} onChange={(value) => setRow(index, { competence_id: value })} />
							<TextControl __next40pxDefaultSize __nextHasNoMarginBottom label={__('Title', 'wp-eazymatch')} value={row.label ?? ''} onChange={(value) => setRow(index, { label: value })} />
							<Button icon="no-alt" label={__('Remove', 'wp-eazymatch')} isDestructive onClick={() => update({ searchCompetence: rows.filter((_, i) => i !== index) })} />
						</div>
					))}
					<Button variant="secondary" onClick={() => update({ searchCompetence: [...rows, { label: '', competence_id: '' }] })}>{__('Add characteristic', 'wp-eazymatch')}</Button>
				</Section>

				<Section title={__('Applying', 'wp-eazymatch')}>
					<Toggle name="emol_apply_process_directly" label={__('Add applicants directly as candidates', 'wp-eazymatch')} help={__('Off: applications arrive as web registrations for review.', 'wp-eazymatch')} />
					<Text name="emol_apply_email" label={__('Apply by email (address)', 'wp-eazymatch')} type="email" />
					<Text name="emol_apply_email_text" label={__('Text of the email button', 'wp-eazymatch')} />
					<Textarea name="emol_apply_success" label={__('Message after applying', 'wp-eazymatch')} />
				</Section>

				<Section title={__('Text blocks', 'wp-eazymatch')} description={__('Rename the text blocks of a vacancy and choose where they appear.', 'wp-eazymatch')}>
					<div className="eazymatch-admin__textblock">
						<strong>{__('Meta description', 'wp-eazymatch')}</strong>
						<p className="description">{__('Separate field, not a text block. By default only shown in the overview.', 'wp-eazymatch')}</p>
						<CheckboxControl __nextHasNoMarginBottom label={__('Vacancy page', 'wp-eazymatch')} checked={!!draft?.descriptionDisplay?.detail} onChange={(on) => update({ descriptionDisplay: { ...draft.descriptionDisplay, detail: on ? 1 : 0 } })} />
						<CheckboxControl __nextHasNoMarginBottom label={__('Overview (search results)', 'wp-eazymatch')} checked={!!draft?.descriptionDisplay?.list} onChange={(on) => update({ descriptionDisplay: { ...draft.descriptionDisplay, list: on ? 1 : 0 } })} />
					</div>
					{(data?.jobTexts || []).map(({ label }) => (
						<div className="eazymatch-admin__textblock" key={label}>
							<TextControl __next40pxDefaultSize __nextHasNoMarginBottom label={label} value={draft?.texts?.[label] ?? label} onChange={(value) => update({ texts: { ...draft.texts, [label]: value } })} />
							<CheckboxControl __nextHasNoMarginBottom label={__('Vacancy page', 'wp-eazymatch')} checked={draft?.textDisplay?.[label] ? !!draft.textDisplay[label].detail : true} onChange={(on) => flag(label, 'detail', on)} />
							<CheckboxControl __nextHasNoMarginBottom label={__('Overview (search results)', 'wp-eazymatch')} checked={draft?.textDisplay?.[label] ? !!draft.textDisplay[label].list : false} onChange={(on) => flag(label, 'list', on)} />
						</div>
					))}
				</Section>

				<Section title={__('Filter', 'wp-eazymatch')} description={__('Only show vacancies with these characteristics (nothing selected = all).', 'wp-eazymatch')}>
					<Tree nodes={data?.statusTree} selected={draft?.filter?.status} onChange={(status) => update({ filter: { ...draft.filter, status } })} />
					{(data?.competenceTree || []).map((group) => (
						<div key={group.id}>
							<h3>{group.name}</h3>
							<Tree nodes={group.children} selected={draft?.filter?.competence} onChange={(competence) => update({ filter: { ...draft.filter, competence } })} />
						</div>
					))}
				</Section>
			</Screen>
		</SettingsContext.Provider>
	);
}
