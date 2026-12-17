import { Button, TextControl } from '@wordpress/components';
import { useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { post, useScreenData } from '../../api';
import CompetenceSelect from '../../components/CompetenceSelect';
import Screen from '../../components/Screen';
import Section from '../../components/Section';
import useDraft from '../../components/useDraft';
import { NumberField, SettingsContext, Textarea, Toggle } from '../../components/fields';
import { useSiteSettings } from '../../settings';

/** Vacatures › Overzicht en zoeken: wat de zoekresultaten tonen en waarop bezoekers kunnen filteren. */
export default function Search({ screen }) {
	const settings = useSiteSettings();
	const { data, error } = useScreenData('job');
	const source = useMemo(() => data && { searchCompetence: data.searchCompetence }, [data]);
	const [draft, update, dirty, saved] = useDraft(source);

	const save = async () => {
		if (settings.hasEdits) {
			await settings.save();
		}
		if (dirty) {
			await post('job', { searchCompetence: draft.searchCompetence });
			saved();
		}
	};

	const rows = draft?.searchCompetence || [];
	const setRow = (index, patch) => update({ searchCompetence: rows.map((row, i) => (i === index ? { ...row, ...patch } : row)) });

	return (
		<SettingsContext.Provider value={settings}>
			<Screen
				screen={screen}
				intro={__('What the vacancy overview shows and what visitors can search on.', 'wp-eazymatch')}
				loading={settings.loading || !data}
				error={error}
				dirty={settings.hasEdits || dirty}
				onSave={save}
				needsConnection
				connected={data?.connected}
			>
				<Section title={__('Search results', 'wp-eazymatch')} description={__('Shown with each vacancy in the overview.', 'wp-eazymatch')}>
					<div className="eazymatch-admin__toggles">
						<Toggle name="emol_job_search_date" label={__('Publication date', 'wp-eazymatch')} />
						<Toggle name="emol_job_search_hours" label={__('Hours', 'wp-eazymatch')} />
						<Toggle name="emol_job_search_city" label={__('City', 'wp-eazymatch')} />
						<Toggle name="emol_job_search_region" label={__('Region', 'wp-eazymatch')} />
						<Toggle name="emol_job_search_startdate" label={__('Start date', 'wp-eazymatch')} />
						<Toggle name="emol_job_search_enddate" label={__('End date', 'wp-eazymatch')} />
						<Toggle name="emol_job_search_logo" label={__('Company logos', 'wp-eazymatch')} />
					</div>
					<NumberField name="emol_job_amount_pp" label={__('Results per page', 'wp-eazymatch')} />
					<Textarea name="emol_job_no_result" label={__('Message when nothing is found', 'wp-eazymatch')} />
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
					<Textarea name="emol_job_competence_exclude" rows={2} label={__('Do not show these match profile items', 'wp-eazymatch')} help={__('Names or IDs, separated by commas.', 'wp-eazymatch')} />
				</Section>
			</Screen>
		</SettingsContext.Provider>
	);
}
