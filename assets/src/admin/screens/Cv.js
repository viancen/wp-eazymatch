import { useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { post, useScreenData } from '../api';
import Screen from '../components/Screen';
import Section from '../components/Section';
import Tree from '../components/Tree';
import useDraft from '../components/useDraft';
import { NumberField, SettingsContext, Slug, Text, Textarea, Toggle } from '../components/fields';
import { useSiteSettings } from '../settings';

export default function Cv() {
	const settings = useSiteSettings();
	const { data, error } = useScreenData('cv');
	const source = useMemo(() => data && { filter: data.filter }, [data]);
	const [draft, update, dirty, saved] = useDraft(source);

	const save = async () => {
		if (settings.hasEdits) {
			await settings.save();
		}
		if (dirty) {
			await post('cv', draft);
			saved();
		}
	};

	return (
		<SettingsContext.Provider value={settings}>
			<Screen screen="cv" intro={__('Anonymised candidate profiles on your website, and the requests companies send for them.', 'wp-eazymatch')} loading={settings.loading || !data} error={error} dirty={settings.hasEdits || dirty} onSave={save} needsConnection connected={data?.connected}>
				<Section title={__('Profiles', 'wp-eazymatch')}>
					<Slug name="emol_cv_url" label={__('Profile address', 'wp-eazymatch')} help={__('For example: cv', 'wp-eazymatch')} />
					<Slug name="emol_cv_search_url" label={__('Search address', 'wp-eazymatch')} help={__('For example: search-cv', 'wp-eazymatch')} />
					<Toggle name="emol_cv_secure" label={__('Only when logged in (companies)', 'wp-eazymatch')} />
					<Text name="emol_react_cv_error_secure" label={__('Message without access', 'wp-eazymatch')} />
					<Toggle name="emol_cv_search_picture" label={__('Show photos', 'wp-eazymatch')} />
					<Toggle name="emol_cv_search_desc" label={__('Description in the results', 'wp-eazymatch')} />
					<NumberField name="emol_cv_amount_pp" label={__('Results per page', 'wp-eazymatch')} />
					<Text name="emol_cv_header" label={__('Profile heading', 'wp-eazymatch')} />
					<Textarea name="emol_cv_no_result" label={__('Message when nothing is found', 'wp-eazymatch')} />
				</Section>
				<Section title={__('Requests from companies', 'wp-eazymatch')}>
					<Slug name="emol_react_url_cv" label={__('Request address', 'wp-eazymatch')} help={__('For example: respond-cv', 'wp-eazymatch')} />
					<Textarea name="emol_react_success" label={__('Message after a request or registration', 'wp-eazymatch')} />
				</Section>
				<Section title={__('Filter', 'wp-eazymatch')} description={__('Only show candidates with this status (nothing selected = all).', 'wp-eazymatch')}>
					<Tree nodes={data?.statusTree} selected={draft?.filter} onChange={(filter) => update({ filter })} />
				</Section>
			</Screen>
		</SettingsContext.Provider>
	);
}
