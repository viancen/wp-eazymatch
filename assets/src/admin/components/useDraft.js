import { useCallback, useEffect, useState } from '@wordpress/element';

/** Lokale kopie van samengestelde instellingen, met 'gewijzigd' tot de volgende `reset`. */
export default function useDraft(source) {
	const [draft, setDraft] = useState(source);
	const [dirty, setDirty] = useState(false);

	useEffect(() => {
		setDraft(source);
		setDirty(false);
	}, [source]);

	const update = useCallback((patch) => {
		setDraft((current) => (typeof patch === 'function' ? patch(current) : { ...current, ...patch }));
		setDirty(true);
	}, []);

	return [draft, update, dirty, () => setDirty(false)];
}
