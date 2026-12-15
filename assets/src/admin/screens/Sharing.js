import { ExternalLink } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { useScreenData } from '../api';
import Screen from '../components/Screen';
import Section from '../components/Section';
import { SettingsContext, Toggle } from '../components/fields';
import { useSiteSettings } from '../settings';

const boards = () => ({
	indeed: { name: 'Indeed', note: __('XML feed for Indeed. Direct employers still use this feed; the Job Sync API is for ATS partners only.', 'wp-eazymatch'), docs: 'https://developer.indeed.com/docs/indeed-apply/xml-job-feed/' },
	jooble: { name: 'Jooble', note: __('XML feed for the Jooble aggregator.', 'wp-eazymatch'), docs: 'https://jooble.org/advertisers' },
	adzuna: { name: 'Adzuna', note: __('XML feed for Adzuna. Sign up as an advertiser with Adzuna.', 'wp-eazymatch'), docs: 'https://www.adzuna.nl' },
	rss: { name: 'RSS', note: __('Short vacancy feed for feed readers and automatic reposting.', 'wp-eazymatch') },
	rssfull: { name: __('RSS (full)', 'wp-eazymatch'), note: __('Like RSS, but with the full text blocks.', 'wp-eazymatch') },
	atom: { name: 'Atom', note: __('Atom 1.0 feed, an alternative to RSS.', 'wp-eazymatch') },
	json: { name: 'JSON', note: __('Machine-readable JSON list of published vacancies.', 'wp-eazymatch') },
	sitemap: { name: __('Sitemap (XML)', 'wp-eazymatch'), note: __('XML sitemap of the vacancy addresses for search engines.', 'wp-eazymatch') },
});

function Feed({ feed }) {
	const info = boards()[feed.slug] || { name: feed.slug };
	return (
		<div className="eazymatch-admin__feed">
			<Toggle name={feed.option} label={info.name} />
			{info.note && <p className="description">{info.note}</p>}
			<p className="eazymatch-admin__feed-url">
				<ExternalLink href={feed.url}>{feed.url}</ExternalLink>
			</p>
			{info.docs && (
				<p>
					<ExternalLink href={info.docs}>{__('Documentation', 'wp-eazymatch')}</ExternalLink>
				</p>
			)}
		</div>
	);
}

export default function Sharing() {
	const settings = useSiteSettings();
	const { data, error } = useScreenData('sharing');
	const feeds = data?.feeds || [];
	const jobBoards = feeds.filter((f) => ['indeed', 'jooble', 'adzuna'].includes(f.slug));
	const own = feeds.filter((f) => !['indeed', 'jooble', 'adzuna'].includes(f.slug));

	return (
		<SettingsContext.Provider value={settings}>
			<Screen screen="sharing" intro={__('Sharing buttons, Google for Jobs and vacancy feeds.', 'wp-eazymatch')} loading={settings.loading || !data} error={error} dirty={settings.hasEdits} onSave={settings.save}>
				<Section title={__('Sharing on the vacancy page', 'wp-eazymatch')} description={__('Visitors share a vacancy via the official share screens of LinkedIn, Facebook and X, plus WhatsApp, email and the share sheet of their device.', 'wp-eazymatch')}>
					<Toggle name="emol_sharing_links" label={__('Sharing buttons', 'wp-eazymatch')} />
				</Section>
				<Section title={__('Google for Jobs', 'wp-eazymatch')} description={__('Adds a JobPosting (JSON-LD) to the vacancy page so Google can include the vacancy in Google for Jobs. No Google account needed.', 'wp-eazymatch')}>
					<Toggle name="emol_sharing_googlejobs" label={__('Structured data', 'wp-eazymatch')} />
				</Section>
				<Section title={__('Feeds for job boards', 'wp-eazymatch')} description={__('SimplyHired, Trovit, Uitzendbureau.nl and the short-link feed have been removed; those programmes no longer exist. Their addresses now answer "gone" (410).', 'wp-eazymatch')}>
					<div className="eazymatch-admin__feeds">{jobBoards.map((feed) => <Feed key={feed.slug} feed={feed} />)}</div>
				</Section>
				<Section title={__('Own feeds', 'wp-eazymatch')}>
					<div className="eazymatch-admin__feeds">{own.map((feed) => <Feed key={feed.slug} feed={feed} />)}</div>
				</Section>
			</Screen>
		</SettingsContext.Provider>
	);
}
