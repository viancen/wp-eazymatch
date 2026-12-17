import { Button } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { screenUrl } from '../api';
import Screen from './Screen';
import Section from './Section';

/** Dit scherm heeft een werkende verbinding met EazyMatch nodig. */
export default function Locked({ screen }) {
	return (
		<Screen screen={screen}>
			<Section title={__('First connect with EazyMatch', 'wp-eazymatch')}>
				<p>{__('This screen uses data from your EazyMatch environment. Fill in your connection details first; the setup assistant takes you through it in a few steps.', 'wp-eazymatch')}</p>
				<p>
					<Button variant="primary" __next40pxDefaultSize href={screenUrl('overview/setup')}>{__('Start the setup', 'wp-eazymatch')}</Button>
				</p>
			</Section>
		</Screen>
	);
}
