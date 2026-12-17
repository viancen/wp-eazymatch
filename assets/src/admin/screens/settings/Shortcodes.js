import { Button } from '@wordpress/components';
import { useCopyToClipboard } from '@wordpress/compose';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { useScreenData } from '../../api';
import Screen from '../../components/Screen';
import Section from '../../components/Section';

function Copy({ text }) {
	const [copied, setCopied] = useState(false);
	const ref = useCopyToClipboard(text, () => {
		setCopied(true);
		setTimeout(() => setCopied(false), 1500);
	});
	return (
		<Button ref={ref} variant="tertiary" size="small">
			{copied ? __('Copied', 'wp-eazymatch') : __('Copy', 'wp-eazymatch')}
		</Button>
	);
}

export default function Shortcodes({ screen }) {
	const { data, error } = useScreenData('shortcodes');

	return (
		<Screen screen={screen} intro={__('All [eazymatch] shortcodes. In the block editor you can use the EazyMatch blocks instead; they show the same content.', 'wp-eazymatch')} loading={!data} error={error}>
			{Object.entries(data?.registry || {}).map(([view, info]) => (
				<Section key={view} title={`view="${view}"`} description={info.description}>
					{Object.keys(info.params || {}).length > 0 && (
						<table className="widefat striped eazymatch-admin__table">
							<thead>
								<tr>
									<th>{__('Attribute', 'wp-eazymatch')}</th>
									<th>{__('Value', 'wp-eazymatch')}</th>
									<th>{__('Default', 'wp-eazymatch')}</th>
									<th>{__('Explanation', 'wp-eazymatch')}</th>
								</tr>
							</thead>
							<tbody>
								{Object.entries(info.params).map(([name, param]) => (
									<tr key={name}>
										<td><code>{name}</code>{param.required ? ' *' : ''}</td>
										<td>{param.type}</td>
										<td>{param.default}</td>
										<td>{param.description}{param.example && <><br /><code>{param.example}</code></>}</td>
									</tr>
								))}
							</tbody>
						</table>
					)}
					<ul className="eazymatch-admin__examples">
						{(info.examples || []).map((example) => (
							<li key={example}>
								<code>{example}</code> <Copy text={example} />
							</li>
						))}
					</ul>
				</Section>
			))}
			{data?.jobTexts?.length > 0 && (
				<Section title={__('Text blocks of a vacancy', 'wp-eazymatch')} description={__('For the job-teaser-text attribute.', 'wp-eazymatch')}>
					<table className="widefat striped eazymatch-admin__table">
						<thead>
							<tr>
								<th>ID</th>
								<th>{__('Title', 'wp-eazymatch')}</th>
							</tr>
						</thead>
						<tbody>
							{data.jobTexts.map((text) => (
								<tr key={text.id ?? text.label}>
									<td><code>{text.id}</code></td>
									<td>{text.label}</td>
								</tr>
							))}
						</tbody>
					</table>
				</Section>
			)}
		</Screen>
	);
}
