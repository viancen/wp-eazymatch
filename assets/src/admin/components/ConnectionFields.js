import { Button, Notice, TextControl } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { post } from '../api';
import Section from './Section';
import { Text } from './fields';

/**
 * De verbinding met EazyMatch: adres, instance, key en secret, met testen. `save` slaat de instellingen
 * op (core-data); daarna wordt het secret (alleen schrijven) gezet en de verbinding getest.
 */
export function useConnection(settings, initial) {
	const [secret, setSecret] = useState('');
	const [hasSecret, setHasSecret] = useState(!!initial?.hasSecret);
	const [connection, setConnection] = useState(initial?.connection || null);
	const [testing, setTesting] = useState(false);

	const test = async () => {
		setTesting(true);
		try {
			const result = await post('connection', {});
			setConnection(result);
			if (window.eazymatchAdmin) {
				window.eazymatchAdmin.connected = !!result.ok;
			}
			return result;
		} finally {
			setTesting(false);
		}
	};

	const save = async () => {
		if (settings.hasEdits) {
			await settings.save();
		}
		if (secret !== '') {
			const result = await post('secret', { secret });
			setSecret('');
			setHasSecret(result.hasSecret);
		}
		return test();
	};

	return { secret, setSecret, hasSecret, connection, testing, test, save, dirty: settings.hasEdits || secret !== '' };
}

export default function ConnectionFields({ connection, title }) {
	return (
		<>
			{connection.connection && (
				<Notice status={connection.connection.ok ? 'success' : 'error'} isDismissible={false} className="eazymatch-admin__notice">
					{connection.connection.message}
				</Notice>
			)}
			<Section title={title ?? __('Your EazyMatch account', 'wp-eazymatch')} description={__('You received these details from EazyMatch. Nothing else works until the connection does.', 'wp-eazymatch')}>
				<Text name="emol_service_url" label={__('API address', 'wp-eazymatch')} help={__('Usually https://api.eazymatch.cloud', 'wp-eazymatch')} type="url" />
				<Text name="emol_instance" label={__('Instance name', 'wp-eazymatch')} />
				<Text name="emol_key" label={__('Key', 'wp-eazymatch')} />
				<TextControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					type="password"
					autoComplete="new-password"
					label={__('Secret', 'wp-eazymatch')}
					help={connection.hasSecret ? __('A secret is saved. Leave empty to keep it.', 'wp-eazymatch') : __('Not set yet.', 'wp-eazymatch')}
					value={connection.secret}
					onChange={connection.setSecret}
				/>
				<div>
					<Button variant="secondary" __next40pxDefaultSize isBusy={connection.testing} disabled={connection.testing} onClick={connection.test}>
						{__('Test connection', 'wp-eazymatch')}
					</Button>
				</div>
			</Section>
		</>
	);
}
