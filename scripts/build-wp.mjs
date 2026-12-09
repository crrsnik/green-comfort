/**
 * Builds the WordPress theme's generated files from the same sources as the static site:
 *   wordpress/green-comfort/assets/css/main.css   ← src/assets/css (one bundle, same order as Eleventy)
 *   wordpress/green-comfort/assets/js/*.js        ← src/assets/js
 *   wordpress/green-comfort/assets/fonts, brand   ← src/assets/fonts, src/assets/brand
 *   wordpress/green-comfort/assets/inline/*.svg   ← icon sprite + logo lockups (printed inline by PHP)
 *   wordpress/green-comfort/inc/strings.json      ← UI strings (labels, form, aria) in every language
 *
 * Usage: npm run wp:build   (then refresh WordPress — nothing else to do)
 */
import fs from 'node:fs';
import path from 'node:path';
import { CSS_FILES } from './css-files.mjs';

const ROOT = path.resolve(path.dirname(new URL(import.meta.url).pathname), '..');
const SRC = path.join(ROOT, 'src');
const THEME = path.join(ROOT, 'wordpress', 'green-comfort');
const OUT = path.join(THEME, 'assets');

const rel = (p) => path.relative(ROOT, p);
const write = (file, data) => {
  fs.mkdirSync(path.dirname(file), { recursive: true });
  fs.writeFileSync(file, data);
};
const copyDir = (from, to) => {
  fs.rmSync(to, { recursive: true, force: true });
  fs.cpSync(from, to, { recursive: true });
};

/* CSS: same bundle as the static site; font URLs become relative to assets/css/ */
const css = CSS_FILES.map((f) => `/* ${f} */\n` + fs.readFileSync(path.join(SRC, 'assets/css', f), 'utf8'))
  .join('\n')
  .replaceAll('url("/assets/fonts/', 'url("../fonts/');
write(path.join(OUT, 'css/main.css'), css);

copyDir(path.join(SRC, 'assets/js'), path.join(OUT, 'js'));
copyDir(path.join(SRC, 'assets/fonts'), path.join(OUT, 'fonts'));
copyDir(path.join(SRC, 'assets/brand'), path.join(OUT, 'brand'));

/* Inline SVGs: strip the Nunjucks comment from the sprite */
const sprite = fs.readFileSync(path.join(SRC, '_includes/partials/icons.njk'), 'utf8').replace(/\{#[\s\S]*?#\}\s*/g, '');
write(path.join(OUT, 'inline/icons.svg'), sprite.trim() + '\n');
for (const f of ['logo-compact.svg', 'logo-compact-tagline.svg']) {
  fs.copyFileSync(path.join(SRC, '_includes/brand', f), path.join(OUT, 'inline', f));
}

/* UI strings: these stay in code (Polylang → Languages → Translations), page content lives in fields */
const UI_PATHS = ['ui', 'services.more', 'contact.labels', 'contact.form', 'footer'];
const langs = JSON.parse(fs.readFileSync(path.join(SRC, '_data/languages.json'), 'utf8')).map((l) => l.code);
const i18n = Object.fromEntries(
  langs.map((code) => [code, JSON.parse(fs.readFileSync(path.join(SRC, `_data/i18n/${code}.json`), 'utf8'))])
);
const get = (obj, p) => p.split('.').reduce((o, k) => o?.[k], obj);
const strings = {};
const walk = (value, key, code) => {
  if (value && typeof value === 'object' && !Array.isArray(value)) {
    for (const [k, v] of Object.entries(value)) walk(v, `${key}.${k}`, code);
  } else if (typeof value === 'string') {
    (strings[key] ??= {})[code] = value;
  }
};
for (const code of langs) for (const p of UI_PATHS) walk(get(i18n[code], p), p, code);
write(path.join(THEME, 'inc/strings.json'), JSON.stringify(strings, null, 2) + '\n');

console.log(`WordPress theme assets → ${rel(OUT)} (${Object.keys(strings).length} UI strings, ${langs.join('/')})`);
