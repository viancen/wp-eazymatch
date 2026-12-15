// Neemt de ALTCHA-widget (vaste versie, zie package.json) op in build/vendor/, zodat er geen CDN nodig is.
import { copyFileSync, mkdirSync } from 'node:fs';

mkdirSync('build/vendor', { recursive: true });
copyFileSync('node_modules/altcha/dist/altcha.js', 'build/vendor/altcha.js');
