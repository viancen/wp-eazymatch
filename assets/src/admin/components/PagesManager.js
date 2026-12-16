import { Button, ExternalLink, SelectControl, Spinner } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';
import { post } from '../api';

/**
 * De EazyMatch-pagina's: per functie een bestaande pagina kiezen of er een laten aanmaken; of alle
 * ontbrekende in één keer. `data` komt uit data/pages (of data/setup); `onChange` krijgt de nieuwe stand.
 */
export default function PagesManager({ data, onChange }) {
	const [busy, setBusy] = useState(null);
	const { createSuccessNotice, createErrorNotice } = useDispatch(noticesStore);

	const run = async (key, request, message) => {
		setBusy(key);
		try {
			const result = await request();
			onChange(result);
			if (message) {
				createSuccessNotice(typeof message === 'function' ? message(result) : message, { type: 'snackbar' });
			}
		} catch (e) {
			createErrorNotice(e?.message || __('Something went wrong.', 'wp-eazymatch'), { type: 'snackbar' });
		} finally {
			setBusy(null);
		}
	};

	const missing = (data?.functions || []).filter((f) => !f.pageId);
	const createAll = () => run('all', () => post('pages/create', {}), (result) => sprintf(/* translators: %d: number of pages */ __('%d pages created and linked.', 'wp-eazymatch'), result.created.length));
	const create = (key) => run(key, () => post('pages/create', { functions: [key] }), __('Page created and linked.', 'wp-eazymatch'));
	const assign = (key, pageId) =>
		run(key, () => post('pages/assign', { function: key, pageId: parseInt(pageId, 10) || 0 }), (result) =>
			result.blockAdded ? __('Page linked; the EazyMatch block was added to it.', 'wp-eazymatch') : __('Page linked.', 'wp-eazymatch')
		);

	if (!data) {
		return <Spinner />;
	}

	return (
		<div className="eazymatch-admin__pages">
			<div className="eazymatch-admin__pages-head">
				<p>
					{missing.length === 0
						? __('All EazyMatch pages are in place. You can rename them, move them in a menu or add your own text above the EazyMatch block.', 'wp-eazymatch')
						: sprintf(/* translators: %d: number of missing pages */ __('%d pages are still missing. Create them in one go, or choose an existing page per function.', 'wp-eazymatch'), missing.length)}
				</p>
				{missing.length > 0 && (
					<Button variant="primary" __next40pxDefaultSize isBusy={busy === 'all'} disabled={busy !== null} onClick={createAll}>
						{__('Create all missing pages', 'wp-eazymatch')}
					</Button>
				)}
			</div>

			<table className="widefat striped eazymatch-admin__pages-table">
				<thead>
					<tr>
						<th scope="col">{__('Function', 'wp-eazymatch')}</th>
						<th scope="col">{__('Page', 'wp-eazymatch')}</th>
						<th scope="col" className="screen-reader-text">{__('Actions', 'wp-eazymatch')}</th>
					</tr>
				</thead>
				<tbody>
					{data.functions.map((f) => (
						<tr key={f.key}>
							<td>
								<strong>{f.title}</strong>
								<span className={`eazymatch-admin__badge eazymatch-admin__badge--${f.pageId ? 'ok' : 'missing'}`}>{f.pageId ? __('Linked', 'wp-eazymatch') : __('Missing', 'wp-eazymatch')}</span>
								<p className="description">{f.description}</p>
								{f.pageId > 0 && !f.hasContent && <p className="eazymatch-admin__warning">{__('This page has no EazyMatch block; the content is added below its own text.', 'wp-eazymatch')}</p>}
							</td>
							<td>
								<SelectControl
									__next40pxDefaultSize
									__nextHasNoMarginBottom
									hideLabelFromVision
									label={sprintf(/* translators: %s: function */ __('Page for %s', 'wp-eazymatch'), f.title)}
									value={String(f.pageId || '')}
									disabled={busy !== null}
									options={[{ value: '', label: __('— No page —', 'wp-eazymatch') }, ...data.pageOptions.map((p) => ({ value: String(p.value), label: p.label }))]}
									onChange={(value) => assign(f.key, value)}
								/>
								{f.url && (
									<p className="eazymatch-admin__page-links">
										<ExternalLink href={f.url}>{f.url.replace(/^https?:\/\/[^/]+/, '')}</ExternalLink>
										{f.editUrl && <a href={f.editUrl}>{__('Edit page', 'wp-eazymatch')}</a>}
									</p>
								)}
							</td>
							<td className="eazymatch-admin__pages-action">
								{!f.pageId && (
									<Button variant="secondary" isBusy={busy === f.key} disabled={busy !== null} onClick={() => create(f.key)}>
										{sprintf(/* translators: %s: address */ __('Create /%s', 'wp-eazymatch'), f.slug)}
									</Button>
								)}
							</td>
						</tr>
					))}
				</tbody>
			</table>
		</div>
	);
}
