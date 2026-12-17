import { CheckboxControl, TextControl } from '@wordpress/components';
import { useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { post, screenUrl, useScreenData } from '../../api';
import Screen from '../../components/Screen';
import Section from '../../components/Section';
import useDraft from '../../components/useDraft';
import { SettingsContext, Text, Toggle } from '../../components/fields';
import { useSiteSettings } from '../../settings';

/** Vacatures › Vacaturepagina: tekstblokken, titel, deelknoppen en Google for Jobs. */
export default function Detail({ screen }) {
	const settings = useSiteSettings();
	const { data, error } = useScreenData('job');
	const source = useMemo(() => data && { texts: data.texts, textDisplay: data.textDisplay, descriptionDisplay: data.descriptionDisplay }, [data]);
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
			await post('job', { texts: draft.texts, textDisplay, descriptionDisplay: draft.descriptionDisplay });
			saved();
		}
	};

	const flag = (label, context, on) => update({ textDisplay: { ...draft.textDisplay, [label]: { ...(draft.textDisplay?.[label] || {}), [context]: on ? 1 : 0 } } });

	return (
		<SettingsContext.Provider value={settings}>
			<Screen
				screen={screen}
				intro={__('What visitors see on the page of one vacancy, and what search engines get.', 'wp-eazymatch')}
				loading={settings.loading || !data}
				error={error}
				dirty={settings.hasEdits || dirty}
				onSave={save}
				needsConnection
				connected={data?.connected}
			>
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

				<Section title={__('Title and sharing', 'wp-eazymatch')}>
					<Text name="emol_job_header" label={__('Vacancy heading', 'wp-eazymatch')} help={__('Text before the vacancy title in the browser tab and search engines.', 'wp-eazymatch')} />
					<Toggle name="emol_sharing_links" label={__('Sharing buttons', 'wp-eazymatch')} help={__('Visitors share a vacancy via the official share screens of LinkedIn, Facebook and X, plus WhatsApp, email and the share sheet of their device.', 'wp-eazymatch')} />
					<Toggle name="emol_sharing_googlejobs" label={__('Google for Jobs (structured data)', 'wp-eazymatch')} help={__('Adds a JobPosting (JSON-LD) to the vacancy page so Google can include the vacancy in Google for Jobs. No Google account needed.', 'wp-eazymatch')} />
				</Section>

				<Section title={__('More on this page', 'wp-eazymatch')}>
					<p>
						<a href={screenUrl('jobs/contacts')}>{__('Contact block and contact persons', 'wp-eazymatch')}</a> · <a href={screenUrl('forms/apply')}>{__('Applying', 'wp-eazymatch')}</a>
					</p>
				</Section>
			</Screen>
		</SettingsContext.Provider>
	);
}
