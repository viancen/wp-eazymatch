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

/** Link naar een scherm: `menu` of `menu/tabblad` (bijv. `jobs/detail`). */
export function screenUrl(screen = 'overview') {
	const [menu, tab] = screen.split('/');
	const item = (config.menus || []).find((m) => m.key === menu);
	const params = new URLSearchParams({ page: item?.slug || 'emol-admin' });
	if (tab) {
		params.set('tab', tab);
	}
	return `${config.adminUrl}?${params}`;
}

/** Het menu-item van een scherm (`jobs/detail` → het item `jobs`). */
export const menuOf = (screen) => (config.menus || []).find((m) => m.key === String(screen).split('/')[0]);
