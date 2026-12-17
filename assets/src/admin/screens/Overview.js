import { ExternalLink } from '@wordpress/components';
import { __, _n, sprintf } from '@wordpress/i18n';
import { screenUrl, useScreenData } from '../api';
import Screen from '../components/Screen';
import Section from '../components/Section';
import Setup from './Setup';

function Item({ ok, title, text, link, linkText }) {
	return (
		<div className="eazymatch-admin__status-item">
			<span className={`eazymatch-admin__status-icon ${ok ? 'is-ok' : 'is-todo'}`} aria-hidden="true" />
			<div>
				<strong>
					{title}
					<span className="screen-reader-text">{ok ? ` (${__('in order', 'wp-eazymatch')})` : ` (${__('needs attention', 'wp-eazymatch')})`}</span>
				</strong>
				<p>{text}</p>
				{link && (
					<p>
						<a href={screenUrl(link)}>{linkText}</a>
					</p>
				)}
			</div>
		</div>
	);
}

/**
 * Overzicht: de status van de site in één oogopslag. Zolang er geen verbinding is of er pagina's
 * ontbreken, staat hier de installatie-assistent.
 */
export default function Overview({ screen }) {
	const { data, error } = useScreenData('overview');

	if (screen === 'overview/setup' || (data && (!data.connected || !data.pages?.complete))) {
		return <Setup screen="overview/setup" />;
	}

	const pages = data?.pages?.functions || [];
	const jobsPage = pages.find((f) => f.key === 'jobs');
	const s = data?.settings || {};

	return (
		<Screen screen={screen} intro={__('The status of EazyMatch on your website. Use the menu on the left for all settings.', 'wp-eazymatch')} loading={!data} error={error}>
			<Section title={__('Status', 'wp-eazymatch')}>
				<div className="eazymatch-admin__status">
					<Item ok title={__('Connection', 'wp-eazymatch')} text={sprintf(/* translators: %s: name of the EazyMatch environment */ __('Connected with %s.', 'wp-eazymatch'), data?.instance || 'EazyMatch')} link="settings/connection" linkText={__('Connection and company details', 'wp-eazymatch')} />
					<Item ok title={__('Pages', 'wp-eazymatch')} text={sprintf(/* translators: %d: number of pages */ _n('%d page linked.', 'All %d pages linked.', pages.length, 'wp-eazymatch'), pages.length)} link="website/pages" linkText={__('Manage pages', 'wp-eazymatch')} />
					<Item
						ok={s.applyFields > 0}
						title={__('Application form', 'wp-eazymatch')}
						text={s.applyFields > 0 ? sprintf(/* translators: %d: number of fields */ _n('%d field besides the email address.', '%d fields besides the email address.', s.applyFields, 'wp-eazymatch'), s.applyFields) : __('Only asks for an email address.', 'wp-eazymatch')}
						link="forms/apply"
						linkText={__('Choose fields', 'wp-eazymatch')}
					/>
					<Item ok={!!s.privacy} title={__('Privacy statement', 'wp-eazymatch')} text={s.privacy ? __('Applicants agree to your privacy statement.', 'wp-eazymatch') : __('Not filled in: the form does not ask for consent.', 'wp-eazymatch')} link="forms/privacy" linkText={__('Privacy (GDPR)', 'wp-eazymatch')} />
					<Item ok={!!s.googleJobs} title={__('Google for Jobs', 'wp-eazymatch')} text={s.googleJobs ? __('Vacancies carry structured data for Google.', 'wp-eazymatch') : __('Off: Google for Jobs does not see your vacancies.', 'wp-eazymatch')} link="jobs/detail" linkText={__('Vacancy page', 'wp-eazymatch')} />
					<Item ok title={__('Feeds', 'wp-eazymatch')} text={sprintf(/* translators: %d: number of feeds */ _n('%d feed on.', '%d feeds on.', s.feeds || 0, 'wp-eazymatch'), s.feeds || 0)} link="website/feeds" linkText={__('Manage feeds', 'wp-eazymatch')} />
				</div>
			</Section>

			<Section title={__('Useful', 'wp-eazymatch')}>
				<ul className="eazymatch-admin__next">
					{jobsPage?.url && (
						<li>
							<ExternalLink href={jobsPage.url}>{__('View your vacancy page', 'wp-eazymatch')}</ExternalLink>
						</li>
					)}
					<li>
						<a href={screenUrl('overview/setup')}>{__('Run the setup assistant again', 'wp-eazymatch')}</a>
					</li>
					<li>
						<a href={screenUrl('settings/maintenance')}>{__('Factory settings, export and import', 'wp-eazymatch')}</a>
					</li>
				</ul>
			</Section>
		</Screen>
	);
}
