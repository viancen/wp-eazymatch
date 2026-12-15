// Bouwt languages/wp-eazymatch-nl_NL.po uit de .pot en de Nederlandse bronbestanden.
//   languages/source/nl.json         gewone teksten (sleutel = Engelse brontekst)
//   languages/source/legacy-nl.json  de oude EMOL_*-constanten (sleutel = "EMOL_KEY\u0004brontekst")
// Daarna: wp i18n make-mo / make-json / make-php (zie package.json: npm run i18n).
import { createHash } from 'node:crypto';
import { readFileSync, writeFileSync } from 'node:fs';

const pot = readFileSync('languages/wp-eazymatch.pot', 'utf8');
const nl = JSON.parse(readFileSync('languages/source/nl.json', 'utf8'));
const legacy = JSON.parse(readFileSync('languages/source/legacy-nl.json', 'utf8'));

const unquote = (line) => JSON.parse(line.replace(/^[a-z_]+(\[\d\])?\s+/, ''));
const quote = (text) => JSON.stringify(text).replace(/\\u0004/g, '\\004');

const blocks = pot.split(/\n\n+/);
const header = blocks.shift();
const missing = [];
const scripts = {}; // build/x.js => JED-berichten (zelf, omdat wp i18n make-json 'admin.js' verminkt)
const out = [
	header
		.replace(/^# .*\n/gm, '')
		.replace('"Language-Team: LANGUAGE <LL@li.org>\\n"', '"Language-Team: Nederlands\\n"\n"Language: nl_NL\\n"\n"Plural-Forms: nplurals=2; plural=(n != 1);\\n"')
		.replace(/^msgid ""/m, '# Nederlandse vertaling van EazyMatch.\nmsgid ""'),
];

for (const block of blocks) {
	if (!block.trim()) {
		continue;
	}
	const lines = block.split('\n');
	const comments = lines.filter((l) => l.startsWith('#'));
	const fields = {};
	let current = null;
	for (const line of lines.filter((l) => !l.startsWith('#'))) {
		const match = line.match(/^(msgctxt|msgid_plural|msgid|msgstr(?:\[\d\])?)\s/);
		if (match) {
			current = match[1];
			fields[current] = unquote(line);
		} else if (line.startsWith('"') && current) {
			fields[current] += JSON.parse(line);
		}
	}
	const key = fields.msgctxt ? `${fields.msgctxt}\u0004${fields.msgid}` : fields.msgid;
	const translation = fields.msgctxt?.startsWith('EMOL_') ? legacy[key] : nl[key];
	if (translation === undefined) {
		missing.push(key);
	}
	for (const ref of comments.filter((c) => c.startsWith('#: ')).flatMap((c) => c.slice(3).split(' '))) {
		const file = ref.replace(/:\d+$/, '');
		if (file.startsWith('build/') && file.endsWith('.js') && translation !== undefined) {
			scripts[file] ??= {};
			scripts[file][key] = Array.isArray(translation) ? translation : [translation];
		}
	}
	const entry = [...comments];
	if (fields.msgctxt) {
		entry.push(`msgctxt ${quote(fields.msgctxt)}`);
	}
	entry.push(`msgid ${quote(fields.msgid)}`);
	if (fields.msgid_plural !== undefined) {
		const forms = Array.isArray(translation) ? translation : [translation ?? '', translation ?? ''];
		entry.push(`msgid_plural ${quote(fields.msgid_plural)}`, `msgstr[0] ${quote(forms[0])}`, `msgstr[1] ${quote(forms[1])}`);
	} else {
		entry.push(`msgstr ${quote(translation ?? '')}`);
	}
	out.push(entry.join('\n'));
}

writeFileSync('languages/wp-eazymatch-nl_NL.po', `${out.join('\n\n')}\n`);

// Vertalingen voor de scripts: languages/wp-eazymatch-nl_NL-{md5(pad)}.json (wp_set_script_translations).
for (const [file, messages] of Object.entries(scripts)) {
	const hash = createHash('md5').update(file).digest('hex');
	const json = {
		'translation-revision-date': new Date().toISOString(),
		generator: 'wp-eazymatch/tools/i18n.mjs',
		source: file,
		domain: 'messages',
		locale_data: { messages: { '': { domain: 'messages', lang: 'nl_NL', 'plural-forms': 'nplurals=2; plural=(n != 1);' }, ...messages } },
	};
	writeFileSync(`languages/wp-eazymatch-nl_NL-${hash}.json`, JSON.stringify(json));
}
if (missing.length) {
	console.error(`Ontbrekende vertalingen (${missing.length}):\n${missing.join('\n')}`);
	process.exitCode = 1;
}
