import { Button, Card, CardBody, ExternalLink } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { fetchScreen, screenUrl } from '../api';
import ConnectionFields, { useConnection } from '../components/ConnectionFields';
import PagesManager from '../components/PagesManager';
import Screen from '../components/Screen';
import ThemeManager from '../components/ThemeManager';
import { SettingsContext } from '../components/fields';
import { useSiteSettings } from '../settings';

const STEPS = () => [__('Connection', 'wp-eazymatch'), __('Pages', 'wp-eazymatch'), __('Theme', 'wp-eazymatch'), __('Done', 'wp-eazymatch')];

function Steps({ step, setStep, connected }) {
	return (
		<ol className="eazymatch-admin__steps">
			{STEPS().map((label, index) => (
				<li key={label} className={index === step ? 'is-current' : index < step ? 'is-done' : ''}>
					<button type="button" onClick={() => setStep(index)} disabled={index > 0 && !connected} aria-current={index === step ? 'step' : undefined}>
						<span className="eazymatch-admin__step-number">{index + 1}</span> {label}
					</button>
				</li>
			))}
		</ol>
	);
}

function Wizard({ screen, initial, settings }) {
	const connection = useConnection(settings, initial.global);
	const connected = !!connection.connection?.ok;
	const [step, setStep] = useState(connected ? (initial.pages.complete ? 2 : 1) : 0);
	const [pages, setPages] = useState(initial.pages);
	const [theme, setTheme] = useState(initial.status.theme);

	const next = async () => {
		if (step === 0) {
			const result = await connection.save();
			if (result?.ok) {
				setPages(await fetchScreen('pages'));
				setTheme((await fetchScreen('status')).theme);
				setStep(1);
			}
			return;
		}
		setStep(step + 1);
	};

	const jobsPage = pages.functions.find((f) => f.key === 'jobs');

	return (
		<Screen screen={screen} intro={__('Four short steps and your vacancies are on your website.', 'wp-eazymatch')}>
			<Steps step={step} setStep={setStep} connected={connected} />

			{step === 0 && <ConnectionFields connection={connection} title={__('1. Connect with EazyMatch', 'wp-eazymatch')} />}

			{step === 1 && (
				<Card size="medium" className="eazymatch-admin__section">
					<CardBody>
						<h2 className="eazymatch-admin__section-title">{__('2. Pages', 'wp-eazymatch')}</h2>
						<PagesManager data={pages} onChange={setPages} />
					</CardBody>
				</Card>
			)}

			{step === 2 && (
				<Card size="medium" className="eazymatch-admin__section">
					<CardBody>
						<h2 className="eazymatch-admin__section-title">{__('3. Theme (optional)', 'wp-eazymatch')}</h2>
						<ThemeManager theme={theme} onChange={setTheme} />
						{!theme?.available && <p>{__('Your own theme works too: the EazyMatch pages follow its look.', 'wp-eazymatch')}</p>}
					</CardBody>
				</Card>
			)}

			{step === 3 && (
				<Card size="medium" className="eazymatch-admin__section">
					<CardBody>
						<h2 className="eazymatch-admin__section-title">{__('Done', 'wp-eazymatch')}</h2>
						<p>{__('Your vacancies are online. Useful next steps:', 'wp-eazymatch')}</p>
						<ul className="eazymatch-admin__next">
							{jobsPage?.url && (
								<li>
									<ExternalLink href={jobsPage.url}>{__('View your vacancy page', 'wp-eazymatch')}</ExternalLink>
								</li>
							)}
							<li><a href={screenUrl('forms/apply')}>{__('Choose the fields of the application form', 'wp-eazymatch')}</a></li>
							<li><a href={screenUrl('jobs/search')}>{__('Choose what the vacancy overview shows', 'wp-eazymatch')}</a></li>
							<li><a href={screenUrl('forms/privacy')}>{__('Check the privacy statement', 'wp-eazymatch')}</a></li>
							<li><a href={screenUrl('website/feeds')}>{__('Turn on job board feeds', 'wp-eazymatch')}</a></li>
						</ul>
					</CardBody>
				</Card>
			)}

			<div className="eazymatch-admin__savebar">
				{step > 0 && step < 3 && <Button variant="tertiary" __next40pxDefaultSize onClick={() => setStep(step - 1)}>{__('Back', 'wp-eazymatch')}</Button>}
				{step === 2 && <Button variant="secondary" __next40pxDefaultSize onClick={() => setStep(3)}>{__('Skip', 'wp-eazymatch')}</Button>}
				{step < 3 && (
					<Button variant="primary" __next40pxDefaultSize isBusy={connection.testing} disabled={step === 0 ? connection.testing : step === 1 && !pages.complete} onClick={next}>
						{step === 0 ? __('Save and test', 'wp-eazymatch') : step === 1 && !pages.complete ? sprintf(/* translators: %d: number */ __('%d pages missing', 'wp-eazymatch'), pages.functions.filter((f) => !f.pageId).length) : __('Next', 'wp-eazymatch')}
					</Button>
				)}
				{step === 3 && <Button variant="primary" __next40pxDefaultSize href={screenUrl('overview')}>{__('Go to the overview', 'wp-eazymatch')}</Button>}
			</div>
		</Screen>
	);
}

/** De installatie-assistent (Overzicht, zolang de installatie niet klaar is, of via ?tab=setup). */
export default function Setup({ screen = 'overview/setup' }) {
	const settings = useSiteSettings();
	const [initial, setInitial] = useState(null);
	const [error, setError] = useState(null);

	useEffect(() => {
		Promise.all([fetchScreen('global'), fetchScreen('pages'), fetchScreen('status')])
			.then(([global, pages, status]) => setInitial({ global, pages, status }))
			.catch((e) => setError(e.message));
	}, []);

	if (settings.loading || !initial) {
		return <Screen screen={screen} loading error={error} />;
	}

	return (
		<SettingsContext.Provider value={settings}>
			<Wizard screen={screen} initial={initial} settings={settings} />
		</SettingsContext.Provider>
	);
}
