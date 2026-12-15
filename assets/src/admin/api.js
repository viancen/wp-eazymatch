import apiFetch from '@wordpress/api-fetch';
import { useCallback, useEffect, useState } from '@wordpress/element';

export const config = window.eazymatchAdmin || {};

export function fetchScreen(screen) {
	return apiFetch({ path: `/eazymatch/v1/admin/data/${screen}` });
}

export function post(path, data, method = 'POST') {
	return apiFetch({ path: `/eazymatch/v1/admin/${path}`, method, data });
}

/** Gegevens van het scherm (Core-bomen, samengestelde instellingen); `reload` haalt ze opnieuw op. */
export function useScreenData(screen) {
	const [data, setData] = useState(null);
	const [error, setError] = useState(null);
	const load = useCallback(() => {
		setError(null);
		return fetchScreen(screen).then(setData).catch((e) => setError(e.message || String(e)));
	}, [screen]);
	useEffect(() => {
		load();
	}, [load]);

	return { data, setData, error, reload: load };
}

export const screenUrl = (screen) => `${config.adminUrl}?page=${config.screens?.[screen] || 'emol-admin'}`;
