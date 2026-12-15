/**
 * EazyMatch – gedrag op de publieke site, zonder jQuery.
 *
 * Alles is progressive enhancement: zonder script werkt elk formulier en elke zoekopdracht ook
 * (de server valideert en stuurt door). Dit script maakt het alleen sneller en prettiger.
 */
import { __ } from '@wordpress/i18n';
import './style.css';

const ready = (fn) => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn());

/** Zelfde regels als SearchQuery::build() in PHP, zodat de server niet hoeft door te sturen. */
const clean = (value) => encodeURIComponent(String(value).trim().replace(/[,/]/g, ' '));

export function buildSearchPath({ free = '', place = '', range = 0, province = '', competences = [] }) {
	const parts = [];
	if (free.trim() !== '') {
		parts.push(`free,${clean(free)}`);
	}
	if (place.trim() !== '') {
		parts.push(`location,${clean(place)},${Number(range) > 0 ? Number(range) : 50}`);
	}
	if (province.trim() !== '') {
		parts.push(`province,${clean(province)}`);
	}
	const ids = competences.map((id) => parseInt(id, 10)).filter((id) => id > 0);
	if (ids.length) {
		parts.push(`competence,${ids.join(',')}`);
	}

	return parts.length ? parts.join(',') : 'all';
}

function initSearch(form) {
	form.addEventListener('submit', (event) => {
		const base = form.dataset.emolSearch;
		if (!base) {
			return;
		}
		event.preventDefault();
		const data = new FormData(form);
		const path = buildSearchPath({
			free: data.get('emol_free') ?? '',
			place: data.get('emol_place') ?? '',
			range: data.get('emol_range') ?? 0,
			province: data.get('emol_province') ?? '',
			competences: data.getAll('emol_competence[]'),
		});
		window.location.assign(`${base.replace(/\/+$/, '')}/${path}/`);
	});
}

/** Toon de fouten van de server bovenaan en zet de focus erop (WCAG 3.3.1). */
function focusErrorSummary() {
	const summary = document.querySelector('[data-emol-error-summary]');
	if (summary) {
		summary.focus();
		summary.addEventListener('click', (event) => {
			const link = event.target.closest('a[href^="#"]');
			const target = link && document.getElementById(link.hash.slice(1));
			if (target) {
				event.preventDefault();
				target.focus();
				target.scrollIntoView({ block: 'center' });
			}
		});
	}
}

function fieldError(field) {
	const control = field.closest('.emol-field');
	return control?.querySelector('.emol-field__error[data-emol-client]');
}

function setFieldError(field, message) {
	const wrapper = field.closest('.emol-field');
	let error = fieldError(field);
	if (!message) {
		error?.remove();
		field.removeAttribute('aria-invalid');
		wrapper?.classList.remove('emol-field--error');
		return;
	}
	if (!error && wrapper) {
		error = document.createElement('p');
		error.className = 'emol-field__error';
		error.dataset.emolClient = '';
		error.id = `${field.id || field.name}-client-error`;
		wrapper.append(error);
	}
	if (error) {
		error.textContent = message;
		const described = new Set((field.getAttribute('aria-describedby') || '').split(' ').filter(Boolean));
		described.add(error.id);
		field.setAttribute('aria-describedby', [...described].join(' '));
	}
	field.setAttribute('aria-invalid', 'true');
	wrapper?.classList.add('emol-field--error');
}

function validate(field) {
	if (field.validity.valid) {
		setFieldError(field, '');
		return true;
	}
	const message = field.validity.typeMismatch && field.type === 'email'
		? __('This is not a valid email address', 'wp-eazymatch')
		: __('This field is required or not filled in correctly', 'wp-eazymatch');
	setFieldError(field, message);
	return false;
}

/** Sollicitatie-, inschrijf- en reactieformulieren. */
function initForm(form) {
	form.noValidate = true; // eigen meldingen, toegankelijk en vertaald
	const fields = () => [...form.elements].filter((el) => el.willValidate && !el.closest('.emol-hp'));

	form.addEventListener('blur', (event) => {
		if (fields().includes(event.target) && event.target.dataset.emolTouched !== undefined) {
			validate(event.target);
		}
	}, true);
	form.addEventListener('input', (event) => {
		event.target.dataset.emolTouched = '';
		if (event.target.getAttribute('aria-invalid') === 'true') {
			validate(event.target);
		}
	});

	form.addEventListener('submit', (event) => {
		const invalid = fields().filter((field) => !validate(field));
		if (invalid.length) {
			event.preventDefault();
			invalid[0].focus();
			return;
		}
		// Geen dubbele inzending: knop uitzetten en de wachttekst tonen.
		const button = form.querySelector('[data-emol-wait]');
		if (form.dataset.emolSubmitting !== undefined) {
			event.preventDefault();
			return;
		}
		form.dataset.emolSubmitting = '';
		if (button) {
			button.setAttribute('aria-disabled', 'true');
			button.textContent = button.dataset.emolWait;
		}
	});

	form.querySelector('[data-emol-back]')?.addEventListener('click', () => window.history.back());
}

/** Regels toevoegen en verwijderen (opleidingen, werkervaring) in het account. */
let gridIndex = 10000;
function initGrid(grid) {
	const template = grid.querySelector('template.emol_grid_template');
	const rows = grid.querySelector('.emol_grid_rows');
	grid.addEventListener('click', (event) => {
		if (event.target.closest('[data-emol-grid-add]')) {
			event.preventDefault();
			gridIndex += 1;
			const html = template.innerHTML.replace(/templateid/gi, String(gridIndex));
			rows.insertAdjacentHTML('beforeend', html);
			rows.lastElementChild?.querySelector('input, select, textarea')?.focus();
		}
		const remove = event.target.closest('[data-emol-grid-remove]');
		if (remove) {
			event.preventDefault();
			// eslint-disable-next-line no-alert -- bewust een eenvoudige bevestiging, zoals in 7.x
			if (window.confirm(__('Are you sure you want to remove this line?', 'wp-eazymatch'))) {
				remove.closest('.emol_grid_row')?.remove();
				grid.querySelector('[data-emol-grid-add]')?.focus();
			}
		}
	});
}

/** Een vinkje bij een kind zet de ouders aan; een ouder uit zet de kinderen uit (zoals 7.x). */
function initCheckTree(tree) {
	tree.addEventListener('change', (event) => {
		const input = event.target;
		if (input.type !== 'checkbox') {
			return;
		}
		const leaf = input.closest('.emol_checktree_leaf');
		if (input.checked) {
			let parent = leaf?.parentElement?.closest('.emol_checktree_leaf');
			while (parent && tree.contains(parent)) {
				const box = parent.querySelector(':scope > input[type="checkbox"]');
				if (box) {
					box.checked = true;
				}
				parent = parent.parentElement?.closest('.emol_checktree_leaf');
			}
		} else {
			leaf?.querySelectorAll('input[type="checkbox"]').forEach((box) => {
				box.checked = false;
			});
		}
	});
}

/** Deelknoppen: systeemdeelvenster waar het kan, anders een klein venster. */
function initSharing(section) {
	const native = section.querySelector('[data-share="native"]');
	if (native && navigator.share) {
		native.hidden = false;
	}
	section.addEventListener('click', (event) => {
		const button = event.target.closest('.emol-share-btn');
		if (!button) {
			return;
		}
		const mode = button.dataset.share;
		const title = section.dataset.shareTitle || document.title;
		const url = section.dataset.shareUrl || window.location.href;
		if (mode === 'native') {
			event.preventDefault();
			navigator.share?.({ title, url }).catch(() => {});
		} else if (mode === 'popup') {
			event.preventDefault();
			window.open(button.href, 'emol-share', 'noopener,noreferrer,width=640,height=560');
		}
	});
}

ready(() => {
	document.querySelectorAll('form[data-emol-search]').forEach(initSearch);
	document.querySelectorAll('form[data-emol-form], form[data-emol-account]').forEach(initForm);
	document.querySelectorAll('[data-emol-grid]').forEach(initGrid);
	document.querySelectorAll('[data-emol-checktree]').forEach(initCheckTree);
	document.querySelectorAll('.emol-sharing-section').forEach(initSharing);
	focusErrorSummary();
});
