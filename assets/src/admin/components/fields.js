/**
 * Velden die direct aan een WordPress-instelling hangen (via SettingsContext). De opslagvorm is die van
 * 7.x: aan/uit als '1'/'0', formuliervelden als '' / 'yes' / 'yes_req'.
 */
import {
	BaseControl,
	Button,
	ColorPicker,
	Dropdown,
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
	__experimentalNumberControl as NumberControl,
	__experimentalToggleGroupControl as ToggleGroupControl,
	__experimentalToggleGroupControlOption as ToggleGroupControlOption,
} from '@wordpress/components';
import { createContext, useContext, useEffect, useRef } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

export const SettingsContext = createContext({ values: {}, set: () => {} });

const useSetting = (name) => {
	const { values, set } = useContext(SettingsContext);
	return [values[name], (value) => set(name, value)];
};

export function Text({ name, label, help, type = 'text', placeholder }) {
	const [value, setValue] = useSetting(name);
	return <TextControl __next40pxDefaultSize __nextHasNoMarginBottom label={label} help={help} type={type} placeholder={placeholder} value={value ?? ''} onChange={setValue} />;
}

export function Slug({ name, label, help }) {
	const [value, setValue] = useSetting(name);
	return (
		<TextControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={label}
			help={help}
			value={value ?? ''}
			onChange={(next) => setValue(next.replace(/[^a-z0-9-_/]/gi, '').toLowerCase())}
			className="eazymatch-admin__slug"
		/>
	);
}

export function Textarea({ name, label, help, rows = 4, code = false }) {
	const [value, setValue] = useSetting(name);
	return <TextareaControl __nextHasNoMarginBottom label={label} help={help} rows={rows} value={value ?? ''} onChange={setValue} className={code ? 'eazymatch-admin__code' : ''} />;
}

export function Toggle({ name, label, help }) {
	const [value, setValue] = useSetting(name);
	return <ToggleControl __nextHasNoMarginBottom label={label} help={help} checked={value === '1' || value === 1 || value === true} onChange={(on) => setValue(on ? '1' : '0')} />;
}

export function Select({ name, label, help, options }) {
	const [value, setValue] = useSetting(name);
	return <SelectControl __next40pxDefaultSize __nextHasNoMarginBottom label={label} help={help} value={value ?? ''} options={options} onChange={setValue} />;
}

export function PageSelect({ name, label, help, pages }) {
	return <Select name={name} label={label} help={help} options={[{ value: '', label: __('— Select a page —', 'wp-eazymatch') }, ...(pages || [])]} />;
}

export function NumberField({ name, label, help, min = 1, max = 100 }) {
	const [value, setValue] = useSetting(name);
	return <NumberControl __next40pxDefaultSize label={label} help={help} min={min} max={max} value={value ?? ''} onChange={(next) => setValue(parseInt(next, 10) || min)} />;
}

/** Nee / Ja / Ja + verplicht (formuliervelden). */
export function TriState({ name, label }) {
	const [value, setValue] = useSetting(name);
	return (
		<ToggleGroupControl __next40pxDefaultSize __nextHasNoMarginBottom isBlock label={label} value={value || 'no'} onChange={(next) => setValue(next === 'no' ? '' : next)} className="eazymatch-admin__tristate">
			<ToggleGroupControlOption value="no" label={__('No', 'wp-eazymatch')} />
			<ToggleGroupControlOption value="yes" label={__('Yes', 'wp-eazymatch')} />
			<ToggleGroupControlOption value="yes_req" label={__('Required', 'wp-eazymatch')} />
		</ToggleGroupControl>
	);
}

export function Color({ name, label, help, fallback = '#1f5eff' }) {
	const [value, setValue] = useSetting(name);
	const color = value || fallback;
	return (
		<BaseControl __nextHasNoMarginBottom label={label} help={help} id={name}>
			<Dropdown
				renderToggle={({ isOpen, onToggle }) => (
					<Button id={name} variant="secondary" onClick={onToggle} aria-expanded={isOpen} className="eazymatch-admin__color">
						<span className="eazymatch-admin__swatch" style={{ background: color }} aria-hidden="true" /> {color}
					</Button>
				)}
				renderContent={() => <ColorPicker color={color} onChange={setValue} enableAlpha={false} />}
			/>
		</BaseControl>
	);
}

/** Afbeelding uit de mediabibliotheek (bewaart het id). */
export function Media({ name, label, help }) {
	const [value, setValue] = useSetting(name);
	const frame = useRef(null);
	const preview = useRef(null);

	useEffect(() => {
		if (!value || !window.wp?.media) {
			return;
		}
		const attachment = window.wp.media.attachment(value);
		attachment.fetch().then(() => {
			if (preview.current) {
				preview.current.src = attachment.get('sizes')?.medium?.url || attachment.get('url');
			}
		});
	}, [value]);

	const open = () => {
		frame.current ??= window.wp.media({ title: label, library: { type: 'image' }, multiple: false });
		frame.current.off('select').on('select', () => setValue(frame.current.state().get('selection').first().id));
		frame.current.open();
	};

	return (
		<BaseControl __nextHasNoMarginBottom label={label} help={help} id={name}>
			<div className="eazymatch-admin__media">
				{value ? <img ref={preview} alt="" /> : null}
				<Button id={name} variant="secondary" onClick={open}>{value ? __('Replace', 'wp-eazymatch') : __('Choose image', 'wp-eazymatch')}</Button>
				{value ? <Button variant="tertiary" isDestructive onClick={() => setValue(0)}>{__('Remove', 'wp-eazymatch')}</Button> : null}
			</div>
		</BaseControl>
	);
}

/** HTML met de klassieke editor (TinyMCE), zoals de privacyverklaring in 7.x. */
export function RichText({ name, label, help }) {
	const [value, setValue] = useSetting(name);
	const id = `eazymatch-${name}`;
	const latest = useRef(setValue);
	latest.current = setValue;

	useEffect(() => {
		const editor = window.wp?.oldEditor;
		if (!editor) {
			return undefined;
		}
		editor.initialize(id, { tinymce: { wpautop: true, height: 420, setup: (ed) => ed.on('change keyup', () => latest.current(ed.getContent())) }, quicktags: true, mediaButtons: false });
		const textarea = document.getElementById(id);
		const onInput = () => latest.current(textarea.value);
		textarea?.addEventListener('input', onInput);

		return () => {
			textarea?.removeEventListener('input', onInput);
			editor.remove(id);
		};
	}, [id]);

	return (
		<BaseControl __nextHasNoMarginBottom label={label} help={help} id={id}>
			<textarea id={id} className="eazymatch-admin__richtext" defaultValue={value ?? ''} rows={20} />
		</BaseControl>
	);
}
