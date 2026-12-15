// Kopieert de presets (alleen design tokens) naar build/presets/.
import { cpSync, mkdirSync } from 'node:fs';

mkdirSync('build/presets', { recursive: true });
cpSync('assets/src/presets', 'build/presets', { recursive: true });
