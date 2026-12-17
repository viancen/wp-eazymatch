import { Notice } from '@wordpress/components';
import { useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { post, screenUrl, useScreenData } from '../api';
import Screen from '../components/Screen';
import Section from '../components/Section';
import Tree from '../components/Tree';
import useDraft from '../components/useDraft';
import { NumberField, SettingsContext, Text, Textarea, Toggle } from '../components/fields';
import { useSiteSettings } from '../settings';

/** Kandidaten: geanonimiseerde kandidaatprofielen (CV-database) op de website. */
export default function Candidates({ screen }) {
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
			<Screen screen={screen} intro={__('Anonymised candidate profiles on your website. Companies request a candidate with the company form.', 'wp-eazymatch')} loading={settings.loading || !data} error={error} dirty={settings.hasEdits || dirty} onSave={save} needsConnection connected={data?.connected}>
				{data && !data.inUse && (
					<Notice status="info" isDismissible={false} className="eazymatch-admin__notice">
						{__('Not in use yet: no page has been chosen for the candidates.', 'wp-eazymatch')} <a href={screenUrl('website/pages')}>{__('Go to Pages', 'wp-eazymatch')}</a>
					</Notice>
				)}
				<Section title={__('Profiles', 'wp-eazymatch')} description={<a href={screenUrl('forms/company')}>{__('Company form and message after a request', 'wp-eazymatch')}</a>}>
					<Toggle name="emol_cv_secure" label={__('Only when logged in (companies)', 'wp-eazymatch')} />
					<Text name="emol_react_cv_error_secure" label={__('Message without access', 'wp-eazymatch')} />
					<Toggle name="emol_cv_search_picture" label={__('Show photos', 'wp-eazymatch')} />
					<Toggle name="emol_cv_search_desc" label={__('Description in the results', 'wp-eazymatch')} />
					<NumberField name="emol_cv_amount_pp" label={__('Results per page', 'wp-eazymatch')} />
					<Text name="emol_cv_header" label={__('Profile heading', 'wp-eazymatch')} />
					<Textarea name="emol_cv_no_result" label={__('Message when nothing is found', 'wp-eazymatch')} />
				</Section>
				<Section title={__('Filter', 'wp-eazymatch')} description={__('Only show candidates with this status (nothing selected = all).', 'wp-eazymatch')}>
					<Tree nodes={data?.statusTree} selected={draft?.filter} onChange={(filter) => update({ filter })} />
				</Section>
			</Screen>
		</SettingsContext.Provider>
	);
}
