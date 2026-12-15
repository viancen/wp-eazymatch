// Gedrag van de publieke site: zoeken, formuliervalidatie, foutsamenvatting en dubbele inzending.
const { test, expect } = require('@playwright/test');

test('zoekformulier bouwt dezelfde nette URL als de server', async ({ page }) => {
	await page.goto('/vacatures/');
	const form = page.locator('form[data-emol-search]').first();
	await form.locator('input[name="emol_free"]').fill('zorg, avond/dienst');
	await form.locator('input[name="emol_place"]').fill('Utrecht');
	await form.locator('select[name="emol_range"]').selectOption({ index: 1 });
	await Promise.all([page.waitForURL(/vacatures\/free/), form.locator('button[type="submit"]').click()]);
	expect(new URL(page.url()).pathname).toMatch(/^\/vacatures\/free,zorg%20%20avond%20dienst,location,Utrecht,\d+\/$/);
	expect(new URL(page.url()).search).toBe('');
});

test('zoeken zonder script valt terug op de server-redirect', async ({ browser, baseURL }) => {
	const context = await browser.newContext({ javaScriptEnabled: false, baseURL });
	const page = await context.newPage();
	await page.goto('/vacatures/');
	const form = page.locator('form[data-emol-search]').first();
	await form.locator('input[name="emol_free"]').fill('zorg');
	await Promise.all([page.waitForURL(/free,zorg\/$/), form.locator('button[type="submit"]').click()]);
	await context.close();
});

test('sollicitatieformulier: fouten per veld, focus op het eerste foute veld', async ({ page }) => {
	await page.goto('/solliciteren/wondverpleegkundige-6/');
	const form = page.locator('form[data-emol-form]');
	await expect(form).toBeVisible();
	await form.locator('button[type="submit"]').click();
	const firstInvalid = form.locator('[aria-invalid="true"]').first();
	await expect(firstInvalid).toBeFocused();
	expect(await form.locator('.emol-field__error').count()).toBeGreaterThan(0);

	const email = form.locator('input[type="email"]').first();
	await email.fill('geen-adres');
	await email.blur();
	await expect(email).toHaveAttribute('aria-invalid', 'true');
	await email.fill('test@example.org');
	await expect(email).not.toHaveAttribute('aria-invalid', 'true');
});

test('foutsamenvatting van de server krijgt de focus', async ({ page }) => {
	await page.goto('/solliciteren/wondverpleegkundige-6/');
	// Client-validatie omzeilen, zodat de server het formulier afkeurt en de samenvatting toont.
	await page.locator('form[data-emol-form] [required]').evaluateAll((els) => els.forEach((el) => el.removeAttribute('required')));
	await Promise.all([page.waitForLoadState('load'), page.locator('form[data-emol-form] button[type="submit"]').click()]);
	const summary = page.locator('[data-emol-error-summary]');
	await expect(summary).toBeVisible();
	await expect(summary).toBeFocused();
	// Een link in de samenvatting zet de focus op het veld.
	const link = summary.locator('a').first();
	const target = (await link.getAttribute('href')).slice(1);
	await link.click();
	await expect(page.locator(`[id="${target}"]`)).toBeFocused();
});

test('ALTCHA-widget en honeypot staan op het formulier', async ({ page }) => {
	await page.goto('/open-sollicitatie/');
	await expect(page.locator('altcha-widget')).toHaveCount(1);
	const box = await page.locator('.emol-hp input[name="emol_website"]').boundingBox();
	expect(box === null || box.x + box.width < 0).toBeTruthy(); // buiten beeld
	await expect(page.locator('.emol-hp')).toHaveAttribute('aria-hidden', 'true');
});
