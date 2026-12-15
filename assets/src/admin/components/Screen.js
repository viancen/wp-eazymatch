import { Button, Notice, Spinner } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';
import { config, screenUrl } from '../api';

/**
 * Omhulling van elk scherm: kop met logo en titel, meldingen en een vaste opslaan-balk.
 * `onSave` mag een promise teruggeven; fouten worden als melding getoond.
 */
export default function Screen({ screen, intro, loading, error, dirty, onSave, needsConnection, connected, children, actions }) {
	const [saving, setSaving] = useState(false);
	const { createSuccessNotice, createErrorNotice } = useDispatch(noticesStore);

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
					<h1 className="eazymatch-admin__title">{config.titles?.[screen]}</h1>
					{intro && <p className="eazymatch-admin__intro">{intro}</p>}
				</div>
			</header>

			{needsConnection && connected === false && (
				<Notice status="warning" isDismissible={false} className="eazymatch-admin__notice">
					{__('Set up the connection with EazyMatch first; this screen needs data from EazyMatch.', 'wp-eazymatch')}{' '}
					<a href={screenUrl('global')}>{__('Go to Connection', 'wp-eazymatch')}</a>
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
