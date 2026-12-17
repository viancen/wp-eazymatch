import { Button, TextControl, TextareaControl } from '@wordpress/components';
import { useMemo, useRef } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { post, useScreenData } from '../../api';
import Screen from '../../components/Screen';
import Section from '../../components/Section';
import useDraft from '../../components/useDraft';
import { SettingsContext, Text, Toggle } from '../../components/fields';
import { useSiteSettings } from '../../settings';

function PhotoField({ value, onChange }) {
	const frame = useRef(null);
	const open = () => {
		frame.current ??= window.wp.media({ title: __('Photo', 'wp-eazymatch'), library: { type: 'image' }, multiple: false });
		frame.current.off('select').on('select', () => onChange(frame.current.state().get('selection').first().get('url')));
		frame.current.open();
	};

	return (
		<div className="eazymatch-admin__row eazymatch-admin__row--media">
			<TextControl __next40pxDefaultSize __nextHasNoMarginBottom type="url" label={__('Other photo (address)', 'wp-eazymatch')} help={__('Empty: the photo from EazyMatch.', 'wp-eazymatch')} value={value ?? ''} onChange={onChange} />
			<Button variant="secondary" __next40pxDefaultSize onClick={open}>{__('Media library', 'wp-eazymatch')}</Button>
			{value ? <img src={value} alt="" className="eazymatch-admin__thumb" /> : null}
		</div>
	);
}

export default function Contacts({ screen }) {
	const settings = useSiteSettings();
	const { data, error } = useScreenData('managers');
	const source = useMemo(() => data && { settings: data.settings || {} }, [data]);
	const [draft, update, dirty, saved] = useDraft(source);

	const save = async () => {
		if (settings.hasEdits) {
			await settings.save();
		}
		if (dirty) {
			await post('managers', draft);
			saved();
		}
	};
	const set = (user, key, value) => update({ settings: { ...draft.settings, [user.id]: { ...(draft.settings?.[user.id] || {}), id: String(user.id), [key]: value } } });

	return (
		<SettingsContext.Provider value={settings}>
			<Screen screen={screen} intro={__('The contact person shown with a vacancy is its manager in EazyMatch, with name, email, phone and photo from EazyMatch. Fill in a field below only to show something else.', 'wp-eazymatch')} loading={settings.loading || !data} error={error} dirty={settings.hasEdits || dirty} onSave={save} needsConnection connected={data?.connected}>
				<Section title={__('Contact block', 'wp-eazymatch')}>
					<Toggle name="emol_view_manager_contact" label={__('Show the contact block with a vacancy', 'wp-eazymatch')} />
					<Text name="emol_view_manager_heading" label={__('Heading of the contact block', 'wp-eazymatch')} />
				</Section>
				{(data?.users || []).map((user) => {
					const row = draft?.settings?.[user.id] || {};
					return (
						<Section
							key={user.id}
							title={user.fullname}
							description={user.jobs > 0 ? sprintf(/* translators: %d: number of vacancies */ _n('Manager of %d published vacancy', 'Manager of %d published vacancies', user.jobs, 'wp-eazymatch'), user.jobs) : __('No published vacancies', 'wp-eazymatch')}
						>
							{user.core?.photo && !row.photo && <img src={user.core.photo} alt="" className="eazymatch-admin__thumb" />}
							<TextControl __next40pxDefaultSize __nextHasNoMarginBottom label={__('Display name', 'wp-eazymatch')} placeholder={user.core?.name || user.fullname} value={row.displayname ?? ''} onChange={(v) => set(user, 'displayname', v)} />
							<div className="eazymatch-admin__row">
								<TextControl __next40pxDefaultSize __nextHasNoMarginBottom type="email" label={__('Email address', 'wp-eazymatch')} placeholder={user.core?.email} value={row.email ?? ''} onChange={(v) => set(user, 'email', v)} />
								<TextControl __next40pxDefaultSize __nextHasNoMarginBottom type="tel" label={__('Phone number', 'wp-eazymatch')} placeholder={user.core?.phone} value={row.phone ?? ''} onChange={(v) => set(user, 'phone', v)} />
							</div>
							<PhotoField value={row.photo} onChange={(v) => set(user, 'photo', v)} />
							<TextareaControl __nextHasNoMarginBottom label={__('Contact text', 'wp-eazymatch')} value={row.text ?? ''} onChange={(v) => set(user, 'text', v)} />
						</Section>
					);
				})}
			</Screen>
		</SettingsContext.Provider>
	);
}
