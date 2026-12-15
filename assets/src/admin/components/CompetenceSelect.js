import { SelectControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/** Keuze uit het matchprofiel; groepen (niveau 0) zijn niet te kiezen, zoals in 7.x. */
export default function CompetenceSelect({ competences, value, onChange, label }) {
	const options = [
		{ value: '', label: __('— Choose —', 'wp-eazymatch') },
		...(competences || []).map((item) => ({
			value: String(item.id),
			label: `${'  '.repeat(item.level)}${item.name}`,
			disabled: item.level === 0,
		})),
	];

	return <SelectControl __next40pxDefaultSize __nextHasNoMarginBottom label={label} value={String(value ?? '')} options={options} onChange={onChange} />;
}
