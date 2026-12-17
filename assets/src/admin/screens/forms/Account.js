import { Button, Card, CardBody, CardHeader, Flex, FlexItem, SelectControl, TextControl, ToggleControl, __experimentalConfirmDialog as ConfirmDialog } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';
import { post, useScreenData } from '../../api';
import Screen from '../../components/Screen';
import Section from '../../components/Section';

/**
 * Accountformulieren: de tabbladen die een ingelogde kandidaat ziet (persoonsgegevens, opleidingen …).
 * Opslag zoals 7.x (emol_forminstances + emol_forminstance{id}); per veld label, verplicht, tak van een
 * boom en kolomnamen van een tabel.
 */
function FieldEditor({ field, info, trees, onChange, onRemove, onMove, first, last }) {
	const roots = trees?.[field.id] || [];

	return (
		<Card size="small" className="eazymatch-admin__formfield">
			<CardHeader>
				<strong>{info?.label || field.id}</strong>
				<Flex justify="flex-end" gap={1} expanded={false}>
					<Button icon="arrow-up-alt2" size="small" label={__('Move up', 'wp-eazymatch')} disabled={first} onClick={() => onMove(-1)} />
					<Button icon="arrow-down-alt2" size="small" label={__('Move down', 'wp-eazymatch')} disabled={last} onClick={() => onMove(1)} />
					<Button icon="trash" size="small" isDestructive label={__('Remove', 'wp-eazymatch')} onClick={onRemove} />
				</Flex>
			</CardHeader>
			<CardBody className="eazymatch-admin__fields">
				<TextControl __next40pxDefaultSize __nextHasNoMarginBottom label={__('Label', 'wp-eazymatch')} placeholder={info?.label} value={field.label ?? ''} onChange={(label) => onChange({ ...field, label })} />
				{info?.kind === 'field' && (
					<ToggleControl __nextHasNoMarginBottom label={__('Required', 'wp-eazymatch')} checked={field.allowBlank === false} onChange={(on) => onChange({ ...field, allowBlank: on ? false : undefined })} />
				)}
				{info?.kind === 'tree' && (
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={__('Branch', 'wp-eazymatch')}
						help={__('Show only this part of the tree.', 'wp-eazymatch')}
						value={String(field.treeroot_id ?? '')}
						options={[{ value: '', label: __('Whole tree', 'wp-eazymatch') }, ...roots.map((root) => ({ value: String(root.value), label: root.label }))]}
						onChange={(value) => onChange({ ...field, treeroot_id: value ? parseInt(value, 10) : undefined })}
					/>
				)}
				{info?.kind === 'grid' && (
					<div className="eazymatch-admin__row">
						{Object.entries(info.columns || {}).map(([column, defaultLabel]) => (
							<TextControl
								key={column}
								__next40pxDefaultSize
								__nextHasNoMarginBottom
								label={defaultLabel}
								placeholder={defaultLabel}
								value={field.columnConfig?.[column]?.label ?? ''}
								onChange={(label) => onChange({ ...field, columnConfig: { ...(field.columnConfig || {}), [column]: { label } } })}
							/>
						))}
					</div>
				)}
			</CardBody>
		</Card>
	);
}

export default function Account({ screen }) {
	const { data, setData, error } = useScreenData('account-forms');
	const [current, setCurrent] = useState(null); // id of 'new'
	const [form, setForm] = useState(null);
	const [dirty, setDirty] = useState(false);
	const [confirm, setConfirm] = useState(false);
	const { createSuccessNotice } = useDispatch(noticesStore);

	const forms = data?.forms || [];
	const available = Object.fromEntries((data?.available || []).map((item) => [item.id, item]));

	useEffect(() => {
		if (!data || current !== null) {
			return;
		}
		setCurrent(forms[0]?.id ?? 'new');
	}, [data]); // eslint-disable-line react-hooks/exhaustive-deps

	useEffect(() => {
		const found = forms.find((f) => f.id === current);
		setForm(found ? { label: found.label, fields: found.fields.map((f) => ({ ...f })) } : { label: '', fields: [] });
		setDirty(false);
	}, [current, data]); // eslint-disable-line react-hooks/exhaustive-deps

	const change = (patch) => {
		setForm((f) => ({ ...f, ...patch }));
		setDirty(true);
	};
	const setField = (index, field) => change({ fields: form.fields.map((f, i) => (i === index ? field : f)) });
	const move = (index, delta) => {
		const fields = [...form.fields];
		const [item] = fields.splice(index, 1);
		fields.splice(index + delta, 0, item);
		change({ fields });
	};

	const save = async () => {
		const path = current === 'new' ? 'account-forms' : `account-forms/${current}`;
		const result = await post(path, form, current === 'new' ? 'POST' : 'PUT');
		setData({ ...data, forms: result.forms });
		setCurrent(result.id);
		setDirty(false);
	};

	const remove = async () => {
		setConfirm(false);
		const result = await post(`account-forms/${current}`, {}, 'DELETE');
		setData({ ...data, forms: result.forms });
		setCurrent(result.forms[0]?.id ?? 'new');
		createSuccessNotice(__('Form removed.', 'wp-eazymatch'), { type: 'snackbar' });
	};

	return (
		<Screen
			screen={screen}
			intro={__('The tabs a logged-in candidate sees in their account. Each form is a tab; you choose the fields and their order.', 'wp-eazymatch')}
			loading={!data || !form}
			error={error}
			dirty={dirty && form?.label !== ''}
			onSave={save}
			actions={current !== 'new' && <Button variant="tertiary" isDestructive __next40pxDefaultSize onClick={() => setConfirm(true)}>{__('Remove form', 'wp-eazymatch')}</Button>}
		>
			<div className="eazymatch-admin__formtabs" role="tablist" aria-label={__('Account forms', 'wp-eazymatch')}>
				{forms.map((f) => (
					<Button key={f.id} role="tab" aria-selected={current === f.id} variant={current === f.id ? 'primary' : 'secondary'} onClick={() => setCurrent(f.id)}>
						{f.label || f.id}
					</Button>
				))}
				<Button role="tab" aria-selected={current === 'new'} icon="plus" variant={current === 'new' ? 'primary' : 'tertiary'} onClick={() => setCurrent('new')}>
					{__('New form', 'wp-eazymatch')}
				</Button>
			</div>

			{form && (
				<Section>
					<TextControl __next40pxDefaultSize __nextHasNoMarginBottom label={__('Title of the tab', 'wp-eazymatch')} value={form.label} onChange={(label) => change({ label })} required />
					{form.fields.map((field, index) => (
						<FieldEditor
							key={`${field.id}-${index}`}
							field={field}
							info={available[field.id]}
							trees={data?.trees}
							first={index === 0}
							last={index === form.fields.length - 1}
							onChange={(next) => setField(index, next)}
							onRemove={() => change({ fields: form.fields.filter((_, i) => i !== index) })}
							onMove={(delta) => move(index, delta)}
						/>
					))}
					<Flex align="flex-end">
						<FlexItem isBlock>
							<SelectControl
								__next40pxDefaultSize
								__nextHasNoMarginBottom
								label={__('Add a field', 'wp-eazymatch')}
								value=""
								options={[{ value: '', label: __('— Choose a field —', 'wp-eazymatch') }, ...(data?.available || []).map((item) => ({ value: item.id, label: item.label }))]}
								onChange={(id) => id && change({ fields: [...form.fields, { id, label: '' }] })}
							/>
						</FlexItem>
					</Flex>
				</Section>
			)}

			<ConfirmDialog isOpen={confirm} onConfirm={remove} onCancel={() => setConfirm(false)} confirmButtonText={__('Remove', 'wp-eazymatch')}>
				{__('Remove this form? Candidates will no longer see this tab.', 'wp-eazymatch')}
			</ConfirmDialog>
		</Screen>
	);
}
