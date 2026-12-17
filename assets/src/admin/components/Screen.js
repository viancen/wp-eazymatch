import { Button, Notice, Spinner } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';
import { config, menuOf, screenUrl } from '../api';

/** Tabbladen van het menu-item, als gewone links (elk tabblad heeft een eigen URL). */
function Tabs({ screen }) {
	const menu = menuOf(screen);
	if (!menu?.tabs?.length) {
		return null;
	}
	const current = String(screen).split('/')[1];

	return (
		<nav className="eazymatch-admin__tabs" aria-label={config.titles?.[menu.key]}>
			{menu.tabs.map((tab) => (
				<a key={tab} href={screenUrl(`${menu.key}/${tab}`)} className={`eazymatch-admin__tab${tab === current ? ' is-active' : ''}`} aria-current={tab === current ? 'page' : undefined}>
					{config.titles?.[`${menu.key}/${tab}`] || tab}
				</a>
			))}
		</nav>
	);
}

/**
 * Omhulling van elk scherm: kop met logo, titel van het menu-item, tabbladen, meldingen en een vaste
 * opslaan-balk. `screen` is `menu` of `menu/tabblad`. `onSave` mag een promise teruggeven; fouten worden
 * als melding getoond. Met niet-opgeslagen wijzigingen waarschuwt de browser bij weggaan (ook bij een
 * ander tabblad).
 */
export default function Screen({ screen, intro, loading, error, dirty, onSave, needsConnection, connected, children, actions }) {
	const [saving, setSaving] = useState(false);
	const { createSuccessNotice, createErrorNotice } = useDispatch(noticesStore);
	const menu = menuOf(screen);
	const hasTabs = !!menu?.tabs?.length && String(screen).includes('/');

	useEffect(() => {
		if (!dirty) {
			return undefined;
		}
		const warn = (event) => {
			event.preventDefault();
			event.returnValue = ''; // vereist door oudere browsers
		};
		window.addEventListener('beforeunload', warn);
		return () => window.removeEventListener('beforeunload', warn);
	}, [dirty]);

	const save = async () => {
		setSaving(true);
		try {
			await onSave();
			createSuccessNotice(__('Settings saved.', 'wp-eazymatch'), { type: 'snackbar' });
		} catch (e) {
			createErrorNotice(e?.message || __('The settings could not be saved.', 'wp-eazymatch'), { type: 'snackbar' });
		} finally {
			setSaving(false);
		}
	};

	return (
		<div className="eazymatch-admin">
			<header className="eazymatch-admin__header">
				<img src={config.logo} alt="EazyMatch" width="122" height="44" />
				<div>
					<h1 className="eazymatch-admin__title">{config.titles?.[hasTabs ? menu.key : screen] || config.titles?.[menu?.key]}</h1>
				</div>
			</header>

			<Tabs screen={screen} />

			{intro && <p className="eazymatch-admin__intro">{intro}</p>}

			{needsConnection && connected === false && (
				<Notice status="warning" isDismissible={false} className="eazymatch-admin__notice">
					{__('Set up the connection with EazyMatch first; this screen needs data from EazyMatch.', 'wp-eazymatch')}{' '}
					<a href={screenUrl('settings/connection')}>{__('Go to Connection', 'wp-eazymatch')}</a>
				</Notice>
			)}
			{error && (
				<Notice status="error" isDismissible={false} className="eazymatch-admin__notice">
					{error}
				</Notice>
			)}

			{loading ? (
				<div className="eazymatch-admin__loading">
					<Spinner /> {__('Loading…', 'wp-eazymatch')}
				</div>
			) : (
				<div className="eazymatch-admin__body">{children}</div>
			)}

			{onSave && !loading && (
				<div className="eazymatch-admin__savebar">
					{actions}
					<Button variant="primary" __next40pxDefaultSize isBusy={saving} disabled={saving || !dirty} onClick={save}>
						{saving ? __('Saving…', 'wp-eazymatch') : __('Save changes', 'wp-eazymatch')}
					</Button>
				</div>
			)}
		</div>
	);
}
