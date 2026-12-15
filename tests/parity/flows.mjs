// Draait vaste stromen tegen een WordPress-site met de EazyMatch-plugin en bewaart per stroom
// de HTML en de RPC-aanroepen naar Core (uit het log van rpc-recorder.php).
// Gebruik: node flows.mjs <base-url> <host> <rpc-log> <uitvoermap> [filter]
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';

const [base, host, rpcLog, outDir, only] = process.argv.slice(2);
fs.mkdirSync(outDir, { recursive: true });

let jar = {};
const cookieHeader = () => Object.entries(jar).map(([k, v]) => `${k}=${v}`).join('; ');
function keepCookies(res) {
  for (const c of res.headers.getSetCookie?.() ?? []) {
    const [kv] = c.split(';');
    const i = kv.indexOf('=');
    const k = kv.slice(0, i).trim();
    const v = kv.slice(i + 1).trim();
    if (/expires=Thu, 01 Jan 1970|Max-Age=0/i.test(c) || v === 'deleted') delete jar[k]; else jar[k] = v;
  }
}
async function req(url, opts = {}) {
  let u = url.startsWith('http') ? url.replace(/^https?:\/\/[^/]+/, base) : base + url;
  for (let hop = 0; hop < 6; hop++) {
    const res = await fetch(u, { redirect: 'manual', signal: AbortSignal.timeout(40000), ...opts, headers: { Host: host, Cookie: cookieHeader(), ...(opts.headers || {}) } });
    keepCookies(res);
    const loc = res.headers.get('location');
    if (res.status >= 300 && res.status < 400 && loc) {
      const next = loc.startsWith('http') ? loc.replace(/^https?:\/\/[^/]+/, base) : (loc.startsWith('/') ? base + loc : base + '/' + loc);
      redirects.push(`${res.status} ${loc}`);
      u = next; opts = { method: 'GET' };
      continue;
    }
    return { status: res.status, url: u.replace(base, ''), text: await res.text(), type: res.headers.get('content-type') };
  }
  throw new Error('te veel redirects');
}
let redirects = [];

function rpcSize() { try { return fs.statSync(rpcLog).size; } catch { return 0; } }
function rpcSince(off) {
  try { return fs.readFileSync(rpcLog).subarray(off).toString().trim().split('\n').filter(Boolean).map((l) => JSON.parse(l)); } catch { return []; }
}

async function solveAltcha(html) {
  const m = html.match(/challengeurl="([^"]+)"/);
  if (!m) return null;
  const url = m[1].replace(/&amp;/g, '&');
  const r = await req(url);
  const ch = JSON.parse(r.text);
  for (let n = 0; n <= (ch.maxnumber ?? ch.maxNumber ?? 1e6); n++) {
    if (crypto.createHash('sha256').update(ch.salt + n).digest('hex') === ch.challenge) {
      return Buffer.from(JSON.stringify({ algorithm: ch.algorithm, challenge: ch.challenge, number: n, salt: ch.salt, signature: ch.signature })).toString('base64');
    }
  }
  throw new Error('altcha niet opgelost');
}
function formOf(html, id) {
  const re = new RegExp(`<form[^>]*id="${id}"[^>]*>`, 'i');
  const m = html.match(re);
  if (!m) return null;
  const action = (m[0].match(/action="([^"]*)"/) || [])[1];
  const start = html.indexOf(m[0]);
  const body = html.slice(start, html.indexOf('</form>', start));
  const hidden = {};
  for (const h of body.matchAll(/<input[^>]*type="hidden"[^>]*>/gi)) {
    const n = (h[0].match(/name="([^"]+)"/) || [])[1];
    const v = (h[0].match(/value="([^"]*)"/) || [])[1] ?? '';
    if (n) hidden[n] = v.replace(/&amp;/g, '&');
  }
  return { action: action?.replace(/&amp;/g, '&'), hidden, body };
}
const pdf = Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n');
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', 'base64');

async function submit(pageUrl, formId, fields, files = {}) {
  const page = await req(pageUrl);
  const form = formOf(page.text, formId);
  if (!form) return { status: 0, url: pageUrl, text: 'FORMULIER NIET GEVONDEN\n' + page.text };
  const fd = new FormData();
  for (const [k, v] of Object.entries(form.hidden)) fd.append(k, v);
  for (const [k, v] of Object.entries(fields)) (Array.isArray(v) ? v : [v]).forEach((x) => fd.append(k, x));
  for (const [k, f] of Object.entries(files)) fd.append(k, new Blob([f.data], { type: f.type }), f.name);
  const alt = await solveAltcha(page.text);
  if (alt) fd.append('altcha', alt);
  return req(form.action || pageUrl, { method: 'POST', body: fd });
}

const applicant = {
  gender: 'f', firstname: 'Fleur', middlename: 'van', lastname: 'Testen', zipcode: '1234AB', housenumber: '12', extension: 'a',
  city: 'Testdorp', nationality_id: '', maritalstatus_id: '', title: 'Verpleegkundige', phonenumber: '0612345678',
  phonenumber2: '0201234567', email: 'fleur@example.invalid', 'birthdate-year': '1990', 'birthdate-month': '04', 'birthdate-day': '03',
  birthdate: '1990-04-03', schoolingtype_id: '', searchlocation: 'Utrecht', availablehours: '32', salary: '3500',
  contactvia: 'Website', 'emol-avg-check': 'on', motivation: 'Ik wil graag reageren.\nTweede regel.',
};
const company = {
  gender: 'm', name: 'Testbedrijf BV', firstname: 'Kees', middlename: '', lastname: 'Klant', zipcode: '3511AB', housenumber: '1',
  extension: '', city: 'Utrecht', email: 'kees@example.invalid', phonenumber: '0301234567', department: 'HR', coc: '12345678',
  jobName: 'Teamleider zorg', motivation: 'Wij zoeken iemand.',
};

const flows = {
  'get-vacatures': () => req('/vacatures/'),
  'get-vacatures-zoek': () => req('/vacatures/free,verpleeg/'),
  'get-vacatures-pagina2': () => req('/vacatures/?emol-page=1'),
  'get-vacature': () => req('/vacature/wondverpleegkundige-6/'),
  'get-vacature-onbekend': () => req('/vacature/bestaat-niet-999/'),
  'get-solliciteren': () => req('/solliciteren/wondverpleegkundige-6/'),
  'get-home-jobs': () => req('/home-jobs/'),
  'get-kandidaten': () => req('/kandidaten/'),
  'get-virtueel-vacature': () => req('/vacature-detail/6/wondverpleegkundige/'),
  'get-virtueel-solliciteren': () => req('/reageren-vacature/6/wondverpleegkundige/'),
  'get-open-sollicitatie': () => req('/open-sollicitatie/'),
  'get-virtueel-zoeken': () => req('/vacatures-zoeken/free,zorg/'),
  'get-cv-zoeken': () => req('/cv-zoeken/all/'),
  'get-reageren-cv-open': () => req('/reageren-cv/0/open/'),
  'X-get-account-edit-uitgelogd': () => req('/mijn-account/edit/'),
  'X-get-bedrijf-edit-uitgelogd': () => req('/bedrijf-account/edit/'),
  ...Object.fromEntries(['rss', 'rssfull', 'atom', 'sitemap', 'json', 'indeed', 'jooble', 'adzuna', 'trovit', 'simplyhired', 'uitzendbureau'].map((f) => [`feed-${f}`, () => req(`/em-jobfeed/${f}/`)])),
  'post-sollicitatie': () => submit('/solliciteren/wondverpleegkundige-6/', 'emol-apply-form', applicant,
    { cv: { data: pdf, type: 'application/pdf', name: 'cv.pdf' }, picture: { data: png, type: 'image/png', name: 'foto.png' } }),
  'post-open-sollicitatie': () => submit('/reageren-vacature/0/open/', 'emol-apply-form', { ...applicant, email: 'open@example.invalid' }),
  'post-bedrijf-inschrijving': () => submit('/reageren-cv/0/open/', 'emol-react-form', company,
    { jobDocument: { data: pdf, type: 'application/pdf', name: 'vacature.pdf' }, logo: { data: png, type: 'image/png', name: 'logo.png' } }),
  'post-bedrijf-reactie-kandidaat': () => submit('/reageren-cv/3/kandidaat/', 'emol-react-form', { ...company, email: 'kees2@example.invalid' }),
};

const summary = {};
for (const [name, fn] of Object.entries(flows)) {
  if (only && !name.includes(only)) continue;
  if (name.startsWith('X-') && process.env.SKIP_X) continue;
  jar = {}; redirects = [];
  const off = rpcSize();
  let r;
  try { r = await fn(); } catch (e) { r = { status: -1, url: '', text: String(e.stack || e) }; }
  await new Promise((ok) => setTimeout(ok, 50));
  const rpc = rpcSince(off);
  fs.writeFileSync(path.join(outDir, `${name}.html`), r.text);
  fs.writeFileSync(path.join(outDir, `${name}.rpc.json`), JSON.stringify(rpc, null, 1));
  summary[name] = { status: r.status, final: r.url, redirects, rpc: rpc.map((c) => `${c.svc}.${c.op}${c.ok ? '' : ' (FOUT ' + c.err + ')'}`) };
  console.log(name.padEnd(32), r.status, r.url, '|', summary[name].rpc.filter((x) => !x.startsWith('session.getToken')).join(', ').slice(0, 160));
}
fs.writeFileSync(path.join(outDir, 'summary.json'), JSON.stringify(summary, null, 1));
