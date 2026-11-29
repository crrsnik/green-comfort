/**
 * One-off asset preparation. Run with `npm run brand` whenever files in /assets change.
 * Outputs are committed into /src, so the regular build does NOT depend on this script.
 *
 *  1. Builds the logo set from assets/logo3/green-comfort-horizontal (1).svg (lettering already outlined):
 *       - src/_includes/brand/logo-compact.svg → inline, themable: mark + "Green" / "Comfort" on two lines (header)
 *       - src/_includes/brand/logo-compact-tagline.svg → same, with the tagline as a third line (footer)
 *       - src/_includes/brand/logo-full.svg   → inline, themable via CSS classes (horizontal, with tagline)
 *       - src/assets/brand/logo.svg / logo-on-dark.svg → static, hard-coded colours
 *  2. Favicons from assets/logo3/green-comfort-icon.svg (SVG with a dark-mode media query, 32px PNG),
 *     app icons from assets/logo3/green-comfort-app-icon.svg, and an OG image.
 *  3. Copies the Onest variable font (latin + cyrillic) into src/assets/fonts.
 *  4. Copies portfolio photos from /assets into src/assets/img with readable names
 *     (auto-rotated, metadata stripped, max 2000px).
 */
import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import sharp from 'sharp';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const SRC_ASSETS = path.join(root, 'assets');
const LOGO_DIR = path.join(SRC_ASSETS, 'logo3');
const out = (...p) => path.join(root, 'src', ...p);
const nm = (...p) => path.join(root, 'node_modules', ...p);

await Promise.all(
  ['_includes/brand', 'assets/brand', 'assets/fonts', 'assets/img'].map((d) => fs.mkdir(out(d), { recursive: true }))
);

/* ---------- 1. Logo ---------- */
/* Source: the horizontal logo (house mark + "Green" + "Comfort" + tagline, each word its own path).
   Coordinates below are in that file's 1230×400 viewBox. */
const LOGO_SRC = await fs.readFile(path.join(LOGO_DIR, 'green-comfort-horizontal (1).svg'), 'utf8');
const C = { ink: '#1F4A39', green: '#3D8A5E', warm: '#E8763A', cool: '#5BA9D7' };
const LIGHT = { ink: C.ink, 'ink-stroke': C.ink, green: C.green, word: C.ink, warm: C.warm, 'warm-stroke': C.warm, cool: C.cool };
const DARK = { ...LIGHT, ink: '#F3EFE6', 'ink-stroke': '#F3EFE6', green: '#90D3A7', word: '#F3EFE6' };

// Mark = the transformed <g> before the lettering; lettering = three trailing <path fill d> elements.
const markSrc = LOGO_SRC.match(/<g transform="[^"]+">[\s\S]*<\/g>(?=<path fill=)/)?.[0];
const [greenD, comfortD, taglineD] = [...LOGO_SRC.matchAll(/<path fill="#[0-9A-Fa-f]{6}" d="([^"]+)"\/>/g)].map((m) => m[1]);
if (!markSrc || !greenD || !comfortD || !taglineD) throw new Error('Unexpected logo SVG structure');

// Themable mark: hard-coded colours → CSS classes (see .gc-logo__* in base.css)
const markGroup = markSrc
  .replaceAll(`fill="${C.ink}"`, 'class="gc-logo__ink"').replaceAll(`stroke="${C.ink}"`, 'class="gc-logo__ink-stroke"')
  .replaceAll(`fill="${C.warm}"`, 'class="gc-logo__warm"').replaceAll(`stroke="${C.warm}"`, 'class="gc-logo__warm-stroke"')
  .replaceAll(`fill="${C.cool}"`, 'class="gc-logo__cool"');
if (/#[0-9A-Fa-f]{6}/.test(markGroup)) throw new Error('Logo mark has a colour without a CSS class');

/** Classes → hard-coded fill/stroke, for the static files. */
const bake = (svg, colors) =>
  svg.replace(/class="gc-logo__([a-z-]+)"/g, (m, k) => `${k.endsWith('-stroke') ? 'stroke' : 'fill'}="${colors[k]}"`);

/** Pixel bounding box of an SVG fragment in the 1230×400 space (rasterised, so curves are exact). */
async function bbox(fragment) {
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1230 400" width="2460" height="800">${bake(fragment, LIGHT)}</svg>`;
  const { info } = await sharp(Buffer.from(svg)).flatten({ background: '#fff' }).trim({ threshold: 10 })
    .toBuffer({ resolveWithObject: true });
  const x = -info.trimOffsetLeft / 2, y = -info.trimOffsetTop / 2;
  return { x, y, w: info.width / 2, h: info.height / 2, x2: x + info.width / 2, y2: y + info.height / 2 };
}

const markBox = await bbox(markGroup);
const greenBox = await bbox(`<path d="${greenD}"/>`);
const comfortBox = await bbox(`<path d="${comfortD}"/>`);
const taglineBox = await bbox(`<path d="${taglineD}"/>`);
const r = (n) => Math.round(n * 10) / 10;
// "Green" and "Comfort" share a baseline in the source, so the line box is the union of both.
const lineTop = Math.min(greenBox.y, comfortBox.y);
const lineH = Math.max(greenBox.y2, comfortBox.y2) - lineTop;

/* Compact lockups: mark + "Green" / "Comfort" stacked on two lines (header),
   optionally with the tagline as a third line (footer). The mark is as tall as the text block. */
function lockup({ withTagline = false } = {}) {
  const lineGap = 0.3 * lineH;
  const tagGap = 0.42 * lineH;
  const blockH = lineH * 2 + lineGap + (withTagline ? tagGap + taglineBox.h : 0);
  const markScale = blockH / markBox.h;
  const textX = markBox.w * markScale + 0.38 * lineH;
  const tagTop = lineH * 2 + lineGap + tagGap;
  const w = textX + Math.max(greenBox.w, comfortBox.w, withTagline ? taglineBox.w : 0);
  const inner = `<g transform="scale(${r(markScale * 1000) / 1000}) translate(${r(-markBox.x)} ${r(-markBox.y)})">${markGroup}</g>
  <path class="gc-logo__green" transform="translate(${r(textX - greenBox.x)} ${r(-lineTop)})" d="${greenD}"/>
  <path class="gc-logo__word" transform="translate(${r(textX - comfortBox.x)} ${r(lineH + lineGap - lineTop)})" d="${comfortD}"/>${withTagline ? `
  <path class="gc-logo__word" transform="translate(${r(textX - taglineBox.x)} ${r(tagTop - taglineBox.y)})" d="${taglineD}"/>` : ''}`;
  return { vb: [0, 0, r(w), r(blockH)], inner };
}
const compact = lockup();
const compactTagline = lockup({ withTagline: true });

/* Full horizontal logo (with tagline), trimmed to its content. */
const fullInner = `${markGroup}
  <path class="gc-logo__green" d="${greenD}"/>
  <path class="gc-logo__word" d="${comfortD}"/>
  <path class="gc-logo__word" d="${taglineD}"/>`;
const fullBox = await bbox(fullInner);
const pad = 6;
const fullVb = [r(fullBox.x - pad), r(fullBox.y - pad), r(fullBox.w + 2 * pad), r(fullBox.h + 2 * pad)];

function logoSvg({ vb, inner, full, colors }) {
  const size = `viewBox="${vb.join(' ')}" width="${Math.round(vb[2])}" height="${Math.round(vb[3])}"`;
  return colors
    ? `<svg xmlns="http://www.w3.org/2000/svg" ${size}><title>Green Comfort</title>\n  ${bake(inner, colors)}\n</svg>\n`
    : `<svg class="gc-logo${full ? ' gc-logo--full' : ''}" xmlns="http://www.w3.org/2000/svg" ${size} aria-hidden="true" focusable="false">\n  ${inner}\n</svg>\n`;
}

await fs.writeFile(out('_includes/brand/logo-compact.svg'), logoSvg({ vb: compact.vb, inner: compact.inner }));
await fs.writeFile(out('_includes/brand/logo-compact-tagline.svg'), logoSvg({ vb: compactTagline.vb, inner: compactTagline.inner }));
await fs.writeFile(out('_includes/brand/logo-full.svg'), logoSvg({ vb: fullVb, inner: fullInner, full: true }));
const logoLightStatic = logoSvg({ vb: fullVb, inner: fullInner, colors: LIGHT });
await fs.writeFile(out('assets/brand/logo.svg'), logoLightStatic);
await fs.writeFile(out('assets/brand/logo-on-dark.svg'), logoSvg({ vb: fullVb, inner: fullInner, colors: DARK }));

/* ---------- 2. Favicons + app icons + OG ---------- */
// favicon.svg: the transparent icon, with the house outline switching to cream in dark mode
const iconSrc = await fs.readFile(path.join(LOGO_DIR, 'green-comfort-icon.svg'), 'utf8');
const faviconSvg = iconSrc
  .replaceAll(`fill="${C.ink}"`, 'class="i"').replaceAll(`stroke="${C.ink}"`, 'class="s"')
  .replace(/(<svg[^>]*>)/, `$1<style>.i{fill:${C.ink}}.s{stroke:${C.ink}}@media (prefers-color-scheme:dark){.i{fill:${DARK.ink}}.s{stroke:${DARK.ink}}}</style>`);
await fs.writeFile(out('assets/brand/favicon.svg'), faviconSvg);
await sharp(Buffer.from(iconSrc), { density: 300 }).resize(32, 32).png().toFile(out('assets/brand/favicon-32.png'));

// App icons: the rounded cream tile. Corners are filled with the same cream, because iOS and
// Android apply their own mask; the maskable one gets extra padding to stay inside the safe zone.
const appIcon = await fs.readFile(path.join(LOGO_DIR, 'green-comfort-app-icon.svg'));
const CREAM = '#F3EFE6';
async function appIconPng(size, file, scale = 1) {
  const inner = Math.round(size * scale);
  const tile = await sharp(appIcon, { density: 300 }).resize(inner, inner).flatten({ background: CREAM }).png().toBuffer();
  await sharp({ create: { width: size, height: size, channels: 3, background: CREAM } })
    .composite([{ input: tile, gravity: 'center' }]).png().toFile(out('assets/brand', file));
}
await appIconPng(180, 'apple-touch-icon.png');
await appIconPng(192, 'icon-192.png');
await appIconPng(512, 'icon-512.png');
await appIconPng(512, 'icon-maskable-512.png', 0.84);

// OG image 1200×630: logo on warm paper + hero photo
{
  const photo = await sharp(path.join(SRC_ASSETS, 'photo_2026-11-18 17.08.07.jpeg')).rotate()
    .resize(480, 630, { fit: 'cover', position: 'attention' }).toBuffer();
  const logo = await sharp(Buffer.from(logoLightStatic), { density: 300 }).resize({ width: 600 }).png().toBuffer();
  const bar = Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="720" height="630">
    <rect x="80" y="460" width="64" height="6" fill="${C.warm}"/><rect x="152" y="460" width="32" height="6" fill="${C.cool}"/></svg>`);
  await sharp({ create: { width: 1200, height: 630, channels: 3, background: '#FAF8F3' } })
    .composite([{ input: logo, left: 60, top: 200 }, { input: bar, left: 0, top: 0 }, { input: photo, left: 720, top: 0 }])
    .jpeg({ quality: 84, mozjpeg: true })
    .toFile(out('assets/brand/og-image.jpg'));
}

/* ---------- 3. Fonts ---------- */
for (const subset of ['latin', 'latin-ext', 'cyrillic', 'cyrillic-ext']) {
  const f = `onest-${subset}-wght-normal.woff2`;
  await fs.copyFile(nm('@fontsource-variable/onest/files', f), out('assets/fonts', f));
}

/* ---------- 4. Photos ---------- */
const W = (s) => `WhatsApp Image 2026-11-11 at ${s}.jpeg`;
const P = (s) => `photo_2026-11-18 ${s}.jpeg`;
const photos = {
  'hero.jpg': P('17.08.07'),
  // Heating & heat pumps (+ boilers, UPS, solar)
  'heating-01.jpg': W('22.55.17 (7)'),
  'heating-02.jpg': W('22.55.19'),
  'heating-03.jpg': W('22.55.18 (16)'),
  'heating-04.jpg': W('22.55.18 (17)'),
  'heating-05.jpg': W('22.55.17 (1)'),
  'heating-06.jpg': W('22.55.16 (4)'),
  'heating-07.jpg': W('22.55.18 (11)'),
  'heating-08.jpg': W('22.55.18 (12)'),
  'heating-09.jpg': P('17.08.04'),
  'heating-10.jpg': P('17.08.03'),
  'heating-11.jpg': W('22.55.16 (6)'),
  'heating-12.jpg': W('22.55.19 (10)'),
  'heating-13.jpg': W('22.55.17 (6)'),
  // Plumbing & repairs
  'plumbing-01.jpg': W('22.55.19 (3)'),
  'plumbing-02.jpg': P('17.08.02'),
  'plumbing-03.jpg': P('17.08.01'),
  'plumbing-04.jpg': P('17.08.00'),
  'plumbing-05.jpg': W('22.55.18 (8)'),
  'plumbing-06.jpg': P('17.07.59'),
  'plumbing-07.jpg': W('22.55.18 (14)'),
  'plumbing-08.jpg': W('22.55.18 (13)'),
  // Ventilation & air conditioning
  'ventilation-01.jpg': W('22.55.19 (7)'),
  'ventilation-02.jpg': W('22.55.18 (15)'),
  'ventilation-03.jpg': W('22.55.19 (2)'),
  'ventilation-04.jpg': W('22.55.18 (1)'),
  'ventilation-05.jpg': W('22.55.18 (2)'),
  'ventilation-06.jpg': W('22.55.18 (3)'),
  'ventilation-07.jpg': W('22.55.16 (3)'),
  'ventilation-08.jpg': P('17.08.06'),
  'ventilation-09.jpg': W('22.55.17 (11)'),
  'ventilation-10.jpg': W('22.55.17 (5)'),
};
for (const [dest, src] of Object.entries(photos)) {
  await sharp(path.join(SRC_ASSETS, src)).rotate()
    .resize({ width: 2000, height: 2000, fit: 'inside', withoutEnlargement: true })
    .jpeg({ quality: 88, mozjpeg: true })
    .toFile(out('assets/img', dest));
}

console.log('Brand assets ready.', { fullVb, compact: compact.vb, compactTagline: compactTagline.vb, photos: Object.keys(photos).length });
