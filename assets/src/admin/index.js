/**
 * EazyMatch-beheer: één React-app met een scherm per menu-item, gebouwd met de WordPress-componenten.
 * Eenvoudige instellingen gaan via /wp/v2/settings (core-data), samengestelde via eazymatch/v1/admin.
 */
import { createRoot } from '@wordpress/element';
import App from './App';
import './style.scss';

const root = document.getElementById('eazymatch-admin');
if (root) {
	createRoot(root).render(<App screen={root.dataset.screen} />);
}
