/**
 * Editor voor de EazyMatch-blokken. De blokken worden aan de serverkant getekend (dezelfde code als de
 * shortcodes en widgets); de editor toont een live voorbeeld en de instellingen in de zijbalk.
 */
import { getBlockType, registerBlockType } from '@wordpress/blocks';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, Placeholder, SelectControl, TextControl, ToggleControl, __experimentalNumberControl as NumberControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

const data = window.eazymatchBlocks || {};

const text = (label, help) => ({ type: 'text', label, help });
const number = (label, help) => ({ type: 'number', label, help });
const toggle = (label) => ({ type: 'toggle', label });
const select = (label, options) => ({ type: 'select', label, options });

/** Instellingen per blok, en of er in de editor een voorbeeld kan zijn (niet als het id uit de URL komt). */
const settings = {
	'eazymatch/jobs': {
		controls: {
			limit: number(__('Number of vacancies', 'wp-eazymatch'), __('0 = the number set under Vacancies.', 'wp-eazymatch')),
			competences: text(__('Characteristic IDs', 'wp-eazymatch'), __('Comma-separated, for example 31,152.', 'wp-eazymatch')),
			jobTeaserText: text(__('Text block for the summary', 'wp-eazymatch'), __('ID or title of a vacancy text block.', 'wp-eazymatch')),
		},
	},
	'eazymatch/job-search': {
		controls: {
			title: text(__('Title', 'wp-eazymatch')),
			button: text(__('Button text', 'wp-eazymatch')),
			reset: text(__('Text of the reset link', 'wp-eazymatch'), __('Empty: no link.', 'wp-eazymatch')),
		},
	},
	'eazymatch/job-results': {
		controls: {
			jobTeaserText: text(__('Text block for the summary', 'wp-eazymatch'), __('ID or title of a vacancy text block.', 'wp-eazymatch')),
		},
	},
	'eazymatch/job-detail': { preview: false },
	'eazymatch/apply-form': { preview: false },
	'eazymatch/candidates': {},
	'eazymatch/company-form': {
		preview: false,
		controls: {
			applicantId: number(__('Candidate ID', 'wp-eazymatch'), __('Optional; normally the candidate comes from the URL.', 'wp-eazymatch')),
		},
	},
	'eazymatch/login': { controls: { title: text(__('Title', 'wp-eazymatch')) } },
	'eazymatch/tags': {
		controls: {
			title: text(__('Title', 'wp-eazymatch')),
			pretext: text(__('Text before each tag', 'wp-eazymatch')),
			limit: number(__('Tags per group', 'wp-eazymatch')),
		},
	},
	'eazymatch/latest-jobs': {
		controls: {
			title: text(__('Title', 'wp-eazymatch')),
			limit: number(__('Number of items', 'wp-eazymatch')),
			showDescription: toggle(__('Show description', 'wp-eazymatch')),
		},
	},
	'eazymatch/jobs-by-type': {
		controls: {
			title: text(__('Title', 'wp-eazymatch')),
			filter: select(__('Characteristic', 'wp-eazymatch'), data.jobCharacteristics),
			limit: number(__('Number of items', 'wp-eazymatch')),
			showDescription: toggle(__('Show description', 'wp-eazymatch')),
		},
	},
	'eazymatch/page': {
		preview: false,
		controls: {
			function: select(__('Function', 'wp-eazymatch'), data.pageFunctions),
		},
	},
	'eazymatch/candidates-by-type': {
		controls: {
			title: text(__('Title', 'wp-eazymatch')),
			filter: select(__('Characteristic', 'wp-eazymatch'), data.candidateCharacteristics),
			showDescription: toggle(__('Show description', 'wp-eazymatch')),
		},
	},
};

function Control({ name, control, value, onChange }) {
	switch (control.type) {
		case 'number':
			return <NumberControl __next40pxDefaultSize label={control.label} help={control.help} min={0} value={value} onChange={(next) => onChange(parseInt(next, 10) || 0)} />;
		case 'toggle':
			return <ToggleControl __nextHasNoMarginBottom label={control.label} checked={!!value} onChange={onChange} />;
		case 'select':
			return control.options?.length
				? <SelectControl __next40pxDefaultSize __nextHasNoMarginBottom label={control.label} value={value} options={control.options} onChange={onChange} />
				: <TextControl __next40pxDefaultSize __nextHasNoMarginBottom label={control.label} help={__('Characteristic ID (the list could not be loaded).', 'wp-eazymatch')} value={value} onChange={onChange} />;
		default:
			return <TextControl __next40pxDefaultSize __nextHasNoMarginBottom label={control.label} help={control.help} value={value ?? ''} onChange={onChange} key={name} />;
	}
}

function edit(name) {
	const config = settings[name] || {};

	return function Edit({ attributes, setAttributes }) {
		const blockProps = useBlockProps();
		const controls = Object.entries(config.controls || {});

		return (
			<div {...blockProps}>
				{controls.length > 0 && (
					<InspectorControls>
						<PanelBody title={__('Settings', 'wp-eazymatch')}>
							{controls.map(([key, control]) => (
								<Control key={key} name={key} control={control} value={attributes[key]} onChange={(value) => setAttributes({ [key]: value })} />
							))}
						</PanelBody>
					</InspectorControls>
				)}
				{config.preview === false ? (
					<Placeholder
						icon={getBlockType(name)?.icon?.src}
						label={name === 'eazymatch/page' ? (data.pageFunctions || []).find((f) => f.value === attributes.function)?.label || getBlockType(name)?.title : getBlockType(name)?.title}
						instructions={name === 'eazymatch/page' ? (data.pageFunctions || []).find((f) => f.value === attributes.function)?.description || getBlockType(name)?.description : getBlockType(name)?.description}
					/>
				) : (
					<ServerSideRender block={name} attributes={attributes} skipBlockSupportAttributes />
				)}
			</div>
		);
	};
}

const metadataFiles = require.context('../../../blocks', true, /block\.json$/);
metadataFiles.keys().forEach((file) => {
	const metadata = metadataFiles(file);
	// Titel, omschrijving en attributen komen (vertaald) van de server; hier alleen de editor.
	registerBlockType(metadata.name, { edit: edit(metadata.name), save: () => null });
});
