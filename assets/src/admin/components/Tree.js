import { CheckboxControl } from '@wordpress/components';

/** Boom met vinkjes (filters op status, matchprofiel). Waarden zijn id's (getallen). */
export default function Tree({ nodes, selected, onChange, level = 0 }) {
	if (!Array.isArray(nodes) || nodes.length === 0) {
		return null;
	}
	const set = new Set((selected || []).map(Number));
	const toggle = (id, on) => {
		const next = new Set(set);
		on ? next.add(id) : next.delete(id);
		onChange([...next]);
	};

	return (
		<ul className={`eazymatch-admin__tree eazymatch-admin__tree--${level}`}>
			{nodes.map((node) => (
				<li key={node.id}>
					<CheckboxControl __nextHasNoMarginBottom label={node.name} checked={set.has(Number(node.id))} onChange={(on) => toggle(Number(node.id), on)} />
					<Tree nodes={node.children} selected={selected} onChange={onChange} level={level + 1} />
				</li>
			))}
		</ul>
	);
}
