import apiFetch from '@wordpress/api-fetch';
import { Button, CheckboxControl, FormFileUpload, Modal, Notice, __experimentalConfirmDialog as ConfirmDialog } from '@wordpress/components';
import { dateI18n, getSettings } from '@wordpress/date';
import { useDispatch } from '@wordpress/data';
import { useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';
import { post, useScreenData } from '../../api';
import Screen from '../../components/Screen';
import Section from '../../components/Section';

/** Keuze van onderdelen (groepen) in een dialoog, met waarschuwingen. */
function GroupPicker({ groups, selected, onChange }) {
	return (
		<div className="eazymatch-admin__groups">
			{groups.map((group) => (
				<div key={group.key}>
					<CheckboxControl
						__nextHasNoMarginBottom
						label={group.label}
						help={group.description}
						checked={selected.includes(group.key)}
						onChange={(on) => onChange(on ? [...selected, group.key] : selected.filter((key) => key !== group.key))}
					/>
					{group.warning && selected.includes(group.key) && <p className="eazymatch-admin__group-warning">{group.warning}</p>}
				</div>
			))}
		</div>
	);
}

function ResetDialog({ groups, onClose, onDone }) {
	const resettable = groups.filter((g) => g.resettable);
	const [selected, setSelected] = useState(resettable.filter((g) => g.checked).map((g) => g.key));
	const [busy, setBusy] = useState(false);
	const [error, setError] = useState(null);

	const reset = async () => {
		setBusy(true);
		setError(null);
		try {
			onDone(await post('defaults/reset', { groups: selected }));
		} catch (e) {
			setError(e.message);
			setBusy(false);
		}
	};

	return (
		<Modal title={__('Reset to factory settings', 'wp-eazymatch')} onRequestClose={onClose} size="medium">
			<p>{__('Choose what goes back to the factory settings. Connection, company details, pages, contact persons, your own texts, privacy statement, CSS, colour and logo always stay.', 'wp-eazymatch')}</p>
			<GroupPicker groups={resettable} selected={selected} onChange={setSelected} />
			<p className="description">{__('A snapshot is saved first, so you can undo this.', 'wp-eazymatch')}</p>
			{error && <Notice status="error" isDismissible={false}>{error}</Notice>}
			<div className="eazymatch-admin__savebar eazymatch-admin__savebar--modal">
				<Button variant="tertiary" __next40pxDefaultSize onClick={onClose}>{__('Cancel', 'wp-eazymatch')}</Button>
				<Button variant="primary" isDestructive __next40pxDefaultSize isBusy={busy} disabled={busy || !selected.length} onClick={reset}>
					{sprintf(/* translators: %d: number of parts */ _n('Reset %d part', 'Reset %d parts', selected.length, 'wp-eazymatch'), selected.length)}
				</Button>
			</div>
		</Modal>
	);
}

function ImportDialog({ file, groups, onClose, onDone }) {
	const present = groups.filter((g) => file.data.groups?.[g.key] !== undefined);
	const [selected, setSelected] = useState(present.map((g) => g.key));
	const [busy, setBusy] = useState(false);
	const [error, setError] = useState(null);
	const fromOtherSite = file.data.site && file.data.site !== window.location.origin + '/' && !file.data.site.startsWith(window.location.origin);

	const run = async () => {
		setBusy(true);
		setError(null);
		try {
			onDone(await post('settings/import', { data: file.data, groups: selected }));
		} catch (e) {
			setError(e.message);
			setBusy(false);
		}
	};

	return (
		<Modal title={sprintf(/* translators: %s: file name */ __('Import %s', 'wp-eazymatch'), file.name)} onRequestClose={onClose} size="medium">
			{file.data.exported && (
				<p>
					{sprintf(/* translators: 1: website address, 2: date */ __('Exported from %1$s on %2$s.', 'wp-eazymatch'), file.data.site || '?', dateI18n(getSettings().formats.datetime, file.data.exported))}
				</p>
			)}
			{fromOtherSite && (
				<Notice status="warning" isDismissible={false}>
					{__('This file comes from another website. Match profile questions, search characteristics, filters and text blocks refer to items in an EazyMatch environment; check them after importing if that site uses another environment.', 'wp-eazymatch')}
				</Notice>
			)}
			<GroupPicker groups={present} selected={selected} onChange={setSelected} />
			<p className="description">{__('A snapshot is saved first, so you can undo this.', 'wp-eazymatch')}</p>
			{error && <Notice status="error" isDismissible={false}>{error}</Notice>}
			<div className="eazymatch-admin__savebar eazymatch-admin__savebar--modal">
				<Button variant="tertiary" __next40pxDefaultSize onClick={onClose}>{__('Cancel', 'wp-eazymatch')}</Button>
				<Button variant="primary" __next40pxDefaultSize isBusy={busy} disabled={busy || !selected.length} onClick={run}>
					{sprintf(/* translators: %d: number of parts */ _n('Import %d part', 'Import %d parts', selected.length, 'wp-eazymatch'), selected.length)}
				</Button>
			</div>
		</Modal>
	);
}

/** Instellingen › Onderhoud: fabrieksinstellingen, ongedaan maken, export/import en de cache. */
export default function Maintenance({ screen }) {
	const { data, setData, error } = useScreenData('maintenance');
	const [resetOpen, setResetOpen] = useState(false);
	const [undoOpen, setUndoOpen] = useState(false);
	const [importFile, setImportFile] = useState(null);
	const { createSuccessNotice, createErrorNotice } = useDispatch(noticesStore);
	const groups = data?.groups || [];
	const snapshot = data?.snapshot;
	const label = (key) => groups.find((g) => g.key === key)?.label || key;

	const done = (message) => (result) => {
		setData({ ...data, ...result });
		setResetOpen(false);
		setImportFile(null);
		createSuccessNotice(message, { type: 'snackbar' });
	};

	const undo = async () => {
		setUndoOpen(false);
		try {
			done(__('The last change has been undone.', 'wp-eazymatch'))(await post('defaults/undo', {}));
		} catch (e) {
			createErrorNotice(e.message, { type: 'snackbar' });
		}
	};

	const exportSettings = async () => {
		try {
			const result = await apiFetch({ path: '/eazymatch/v1/admin/settings/export' });
			const blob = new Blob([JSON.stringify(result, null, '\t')], { type: 'application/json' });
			const link = document.createElement('a');
			link.href = URL.createObjectURL(blob);
			link.download = `eazymatch-settings-${window.location.hostname}-${new Date().toISOString().slice(0, 10)}.json`;
			link.click();
			URL.revokeObjectURL(link.href);
		} catch (e) {
			createErrorNotice(e.message, { type: 'snackbar' });
		}
	};

	const chooseFile = async (event) => {
		const file = event.target.files?.[0];
		event.target.value = '';
		if (!file) {
			return;
		}
		try {
			const parsed = JSON.parse(await file.text());
			if (parsed?.format !== 'eazymatch-settings') {
				throw new Error();
			}
			setImportFile({ name: file.name, data: parsed });
		} catch {
			createErrorNotice(__('This is not an EazyMatch settings file.', 'wp-eazymatch'), { type: 'snackbar' });
		}
	};

	const clearCache = async () => {
		await post('cache', {}, 'DELETE');
		createSuccessNotice(__('The cache has been cleared.', 'wp-eazymatch'), { type: 'snackbar' });
	};

	return (
		<Screen screen={screen} intro={__('Factory settings, a backup of your settings and the cache.', 'wp-eazymatch')} loading={!data} error={error}>
			<Section title={__('Factory settings', 'wp-eazymatch')} description={__('A configuration that suits most recruitment websites: the usual fields in the forms, a clear vacancy overview, Google for Jobs on and job board feeds off. New installations start with it.', 'wp-eazymatch')}>
				<p>
					<Button variant="secondary" isDestructive __next40pxDefaultSize onClick={() => setResetOpen(true)}>{__('Reset to factory settings…', 'wp-eazymatch')}</Button>
				</p>
			</Section>

			<Section title={__('Undo', 'wp-eazymatch')}>
				{snapshot ? (
					<>
						<p>
							{sprintf(
								/* translators: 1: "Reset" or "Import", 2: date and time, 3: user name */
								__('%1$s on %2$s by %3$s.', 'wp-eazymatch'),
								snapshot.reason === 'import' ? __('Import', 'wp-eazymatch') : __('Reset to factory settings', 'wp-eazymatch'),
								dateI18n(getSettings().formats.datetime, snapshot.created * 1000),
								snapshot.user || '?'
							)}{' '}
							{snapshot.groups.map(label).join(', ')}.
						</p>
						<p>
							<Button variant="secondary" __next40pxDefaultSize onClick={() => setUndoOpen(true)}>{__('Undo the last change', 'wp-eazymatch')}</Button>
						</p>
					</>
				) : (
					<p>{__('Nothing to undo. Before every reset or import, the plugin saves the current settings so you can go back once.', 'wp-eazymatch')}</p>
				)}
			</Section>

			<Section title={__('Export and import', 'wp-eazymatch')} description={__('A JSON file with all settings except the connection, company details, pages and contact persons. Useful as a backup or to give another website the same configuration.', 'wp-eazymatch')}>
				<div className="eazymatch-admin__buttons">
					<Button variant="secondary" __next40pxDefaultSize onClick={exportSettings}>{__('Export settings', 'wp-eazymatch')}</Button>
					<FormFileUpload accept="application/json,.json" onChange={chooseFile} render={({ openFileDialog }) => <Button variant="secondary" __next40pxDefaultSize onClick={openFileDialog}>{__('Import settings…', 'wp-eazymatch')}</Button>} />
				</div>
			</Section>

			<Section title={__('Cache', 'wp-eazymatch')} description={__('Vacancies, lists and trees from EazyMatch are kept for a short time. Clear the cache to see changes from EazyMatch right away.', 'wp-eazymatch')}>
				<p>
					<Button variant="secondary" __next40pxDefaultSize onClick={clearCache}>{__('Clear cache', 'wp-eazymatch')}</Button>
				</p>
			</Section>

			{resetOpen && <ResetDialog groups={groups} onClose={() => setResetOpen(false)} onDone={done(__('The factory settings have been restored.', 'wp-eazymatch'))} />}
			{importFile && <ImportDialog file={importFile} groups={groups} onClose={() => setImportFile(null)} onDone={done(__('The settings have been imported.', 'wp-eazymatch'))} />}
			<ConfirmDialog isOpen={undoOpen} onConfirm={undo} onCancel={() => setUndoOpen(false)} confirmButtonText={__('Undo', 'wp-eazymatch')}>
				{__('Put back the settings from before the last reset or import?', 'wp-eazymatch')}
			</ConfirmDialog>
		</Screen>
	);
}
