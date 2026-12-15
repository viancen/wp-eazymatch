// Ingelogde stromen (kandidaat en contactpersoon) in een echte browser, met dezelfde opname van de
// Core-aanroepen als flows.mjs. Gebruik:
//   node flows-account.mjs <base-url> <host> <rpc-log> <uitvoermap>
// Nodig: een test-Core met een kandidaat en een contactpersoon die kunnen inloggen (KANDIDAAT_USER/PASS,
// CONTACT_USER/PASS). Schrijft profielwijzigingen, een sollicitatie en een reactie weg: alleen voor test-Cores.
import fs from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');
const [base, host, rpcLog, outDir] = process.argv.slice(2);
fs.mkdirSync(outDir, { recursive: true });
const env = (name, fallback) => process.env[name] || fallback;
const candidate = { username: env('KANDIDAAT_USER', 'sophie@example.invalid'), password: env('KANDIDAAT_PASS', 'Kandidaat-Test-1') };
const contact = { username: env('CONTACT_USER', 'joost@example.invalid'), password: env('CONTACT_PASS', 'Contact-Test-1') };

const rpcSize = () => { try { return fs.statSync(rpcLog).size; } catch { return 0; } };
const rpcSince = (off) => { try { return fs.readFileSync(rpcLog).subarray(off).toString().trim().split('\n').filter(Boolean).map((l) => JSON.parse(l)); } catch { return []; } };
const hostName = host.split(':')[0];

const browser = await chromium.launch({ args: [`--host-resolver-rules=MAP ${hostName} 127.0.0.1`] });
const url = (p) => `http://${host}${p}`;

async function step(name, page, fn) {
  const off = rpcSize();
  let status = '';
  try {
    status = await fn();
  } catch (e) {
    status = 'FOUT ' + String(e.message || e).split('\n')[0];
  }
  await page.waitForTimeout(150);
  const rpc = rpcSince(off);
  fs.writeFileSync(path.join(outDir, `${name}.html`), await page.content().catch(() => ''));
  fs.writeFileSync(path.join(outDir, `${name}.rpc.json`), JSON.stringify(rpc, null, 1));
  console.log(name.padEnd(28), String(status).padEnd(40), '|', rpc.filter((c) => !['getToken'].includes(c.op)).map((c) => `${c.svc}.${c.op}${c.ok ? '' : '(FOUT)'}`).join(', ').slice(0, 200));
}

async function login(page, accountSlug, user) {
  // Zoals het inlogformulier: POST naar /{account}/login/ (7.x en 8.x lezen dezelfde velden).
  const response = await page.request.post(url(`/${accountSlug}/login/`), { form: { EMOL_LOGIN: 'EMOL_LOGIN', username: user.username, password: user.password }, maxRedirects: 0 });
  return `${response.status()} ${response.headers().location || ''}`;
}

async function submitFirstForm(page, selector) {
  const form = page.locator(selector).first();
  await form.waitFor({ timeout: 20000 });
  await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), form.evaluate((f) => { f.noValidate = true; HTMLFormElement.prototype.submit.call(f); })]);
  return `${page.url().replace(/^https?:\/\/[^/]+/, '')}`;
}

// Kandidaat
{
  const context = await browser.newContext();
  const page = await context.newPage();
  page.setDefaultTimeout(45000);
  await step('L-kandidaat-login', page, () => login(page, 'mijn-account', candidate));
  await step('L-kandidaat-profiel', page, async () => (await page.goto(url('/mijn-account/edit/'))).status());
  await step('L-kandidaat-opslaan', page, () => submitFirstForm(page, 'form.emol-account__form, #emol-account-form, form[id^="emol"], .emol-account form, #emol-form-wrapper form, form[method="post"]'));
  await step('L-kandidaat-sollicitatie', page, async () => {
    await page.goto(url('/solliciteren/wondverpleegkundige-6/'));
    const motivation = page.locator('textarea[name="motivation"]');
    if (await motivation.count()) {
      await motivation.first().fill('Graag wil ik reageren.');
    }
    return submitFirstForm(page, 'form[data-emol-form], #emol-apply-form, form#emol-apply-form, .emol-form form');
  });
  await step('L-kandidaat-uitloggen', page, async () => (await page.goto(url('/mijn-account/logout/'))).status());
  await context.close();
}

// Contactpersoon (bedrijf)
{
  const context = await browser.newContext();
  const page = await context.newPage();
  page.setDefaultTimeout(45000);
  await step('L-contact-login', page, () => login(page, 'bedrijf-account', contact));
  await step('L-contact-gegevens', page, async () => (await page.goto(url('/bedrijf-account/edit/'))).status());
  await step('L-contact-opslaan', page, () => submitFirstForm(page, 'form.emol-account__form, .emol-account form, form[method="post"]'));
  await step('L-contact-reactie', page, async () => {
    await page.goto(url('/reageren-cv/3/kandidaat/'));
    const motivation = page.locator('textarea[name="motivation"]');
    if (await motivation.count()) {
      await motivation.first().fill('Wij willen deze kandidaat spreken.');
    }
    return submitFirstForm(page, 'form[data-emol-form], #emol-react-form, .emol-form form');
  });
  await step('L-contact-uitloggen', page, async () => (await page.goto(url('/bedrijf-account/logout/'))).status());
  await context.close();
}

await browser.close();
