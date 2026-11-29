/**
 * One-off asset preparation. Run with `npm run brand` whenever files in /assets change.
 * Outputs are committed into /src, so the regular build does NOT depend on this script.
 *
 *  1. Builds the logo set from assets/logo2/green-comfort-horizontal.svg (lettering already outlined):
 *       - src/_includes/brand/logo-full.svg   → inline, themable via CSS classes (horizontal, with tagline)
 *       - src/_includes/brand/logo-compact.svg → inline, themable: mark + "Green" / "Comfort" on two lines (header)
 *       - src/_includes/brand/logo-compact-tagline.svg → same, with the tagline as a third line (footer)
 *       - src/assets/brand/logo.svg / logo-on-dark.svg → static, hard-coded colours
 *  2. Favicon set from the mark (SVG with dark-mode media query + PNG sizes) and an OG image.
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
const out = (...p) => path.join(root, 'src', ...p);
const nm = (...p) => path.join(root, 'node_modules', ...p);

await Promise.all(
  ['_includes/brand', 'assets/brand', 'assets/fonts', 'assets/img'].map((d) => fs.mkdir(out(d), { recursive: true }))
);

/* ---------- 1. Logo ---------- */
/* Source: assets/logo2/green-comfort-horizontal.svg (already outlined: house mark + "Green Comfort" + tagline).
   Coordinates below are in that file's 1230×400 viewBox. */
const LOGO_SRC = await fs.readFile(path.join(SRC_ASSETS, 'logo2', 'green-comfort-horizontal.svg'), 'utf8');
const C = { ink: '#14306E', word: '#165A26', red: '#E8211D', blue: '#1E92EE' };

// Mark = the transformed <g> before the lettering; lettering = two paths in <g fill="#165A26">.
const markGroup = LOGO_SRC.match(/<g transform="[^"]+">[\s\S]*<\/g>(?=<g fill="#165A26">)/)?.[0];
const [wordmarkD, taglineD] = [...LOGO_SRC.matchAll(/<path d="([^"]+)"\/>/g)].map((m) => m[1]).slice(-2);
if (!markGroup || !wordmarkD || !taglineD) throw new Error('Unexpected logo SVG structure');

/** Swap the logo's hard-coded colours for CSS classes (inline, themable) or other colours (static). */
const recolor = (svg, colors) =>
  colors
    ? svg
        .replaceAll(`"${C.ink}"`, `"${colors.ink}"`).replaceAll(`"${C.word}"`, `"${colors.word}"`)
        .replaceAll(`"${C.red}"`, `"${colors.red}"`).replaceAll(`"${C.blue}"`, `"${colors.blue}"`)
    : svg
        .replaceAll(`fill="${C.ink}"`, 'class="gc-logo__ink"').replaceAll(`stroke="${C.ink}"`, 'class="gc-logo__ink-stroke"')
        .replaceAll(`fill="${C.red}"`, 'class="gc-logo__red"').replaceAll(`stroke="${C.red}"`, 'class="gc-logo__red-stroke"')
        .replaceAll(`fill="${C.blue}"`, 'class="gc-logo__blue"').replaceAll(`fill="${C.word}"`, 'class="gc-logo__word"');

/** Pixel bounding box of an SVG fragment in the 1230×400 space (rasterised, so curves are exact). */
async function bbox(fragment) {
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1230 400" width="2460" height="800">${fragment}</svg>`;
  const { info } = await sharp(Buffer.from(svg)).flatten({ background: '#fff' }).trim({ threshold: 10 })
    .toBuffer({ resolveWithObject: true });
  const x = -info.trimOffsetLeft / 2, y = -info.trimOffsetTop / 2;
  return { x, y, w: info.width / 2, h: info.height / 2, x2: x + info.width / 2, y2: y + info.height / 2 };
}

// Split the wordmark into "Green" and "Comfort" at the widest horizontal gap between sub-paths.
const subpaths = wordmarkD.match(/M[^M]+/g);
const starts = subpaths.map((d) => parseFloat(d.slice(1)));
const order = starts.map((x, i) => [x, i]).sort((p, q) => p[0] - q[0]);
let split = 0, gap = 0;
for (let i = 1; i < order.length; i++) if (order[i][0] - order[i - 1][0] > gap) { gap = order[i][0] - order[i - 1][0]; split = order[i][0]; }
const greenD = subpaths.filter((_, i) => starts[i] < split).join('');
const comfortD = subpaths.filter((_, i) => starts[i] >= split).join('');

const markBox = await bbox(markGroup);
const greenBox = await bbox(`<path d="${greenD}"/>`);
const comfortBox = await bbox(`<path d="${comfortD}"/>`);
const fullBox = await bbox(LOGO_SRC.replace(/^<svg[^>]*>|<\/svg>\s*$/g, ''));
const r = (n) => Math.round(n * 10) / 10;

/* Compact lockups: mark + "Green" / "Comfort" stacked on two lines (header),
   optionally with the tagline as a third line (footer). The mark is as tall as the text block. */
const taglineBox = await bbox(`<path d="${taglineD}"/>`);
function lockup({ withTagline = false } = {}) {
  const lineGap = 0.3 * greenBox.h;
  const tagGap = 0.42 * greenBox.h;
  const blockH = greenBox.h * 2 + lineGap + (withTagline ? tagGap + taglineBox.h : 0);
  const markScale = blockH / markBox.h;
  const markW = markBox.w * markScale;
  const textX = markW + 0.38 * greenBox.h;
  const comfortTop = greenBox.h + lineGap;
  const tagTop = comfortTop + greenBox.h + tagGap;
  const w = textX + Math.max(greenBox.w, comfortBox.w, withTagline ? taglineBox.w : 0);
  const inner = `<g transform="scale(${r(markScale * 1000) / 1000}) translate(${r(-markBox.x)} ${r(-markBox.y)})">${markGroup}</g>
  <g fill="${C.word}">
    <path transform="translate(${r(textX - greenBox.x)} ${r(-greenBox.y)})" d="${greenD}"/>
    <path transform="translate(${r(textX - comfortBox.x)} ${r(comfortTop - greenBox.y)})" d="${comfortD}"/>${withTagline ? `
    <path transform="translate(${r(textX - taglineBox.x)} ${r(tagTop - taglineBox.y)})" d="${taglineD}"/>` : ''}
  </g>`;
  return { vb: [0, 0, r(w), r(blockH)], inner };
}
const compact = lockup();
const compactTagline = lockup({ withTagline: true });
const compactVb = compact.vb;

/* Full horizontal logo (with tagline), trimmed to its content. */
const pad = 6;
const fullVb = [r(fullBox.x - pad), r(fullBox.y - pad), r(fullBox.w + 2 * pad), r(fullBox.h + 2 * pad)];
const fullInner = LOGO_SRC.replace(/^<svg[^>]*>|<\/svg>\s*$/g, '');

function logoSvg({ vb, inner, full, colors }) {
  const attrs = colors
    ? `xmlns="http://www.w3.org/2000/svg" viewBox="${vb.join(' ')}" width="${Math.round(vb[2])}" height="${Math.round(vb[3])}"`
    : `class="gc-logo${full ? ' gc-logo--full' : ''}" xmlns="http://www.w3.org/2000/svg" viewBox="${vb.join(' ')}" width="${Math.round(vb[2])}" height="${Math.round(vb[3])}" aria-hidden="true" focusable="false"`;
  return `<svg ${attrs}>${colors ? '<title>Green Comfort</title>' : ''}
  ${recolor(inner, colors)}
</svg>
`;
}

const LIGHT = C;
const DARK = { ink: '#EEF2F8', word: '#8FD8A0', red: '#F0443D', blue: '#3AA3F5' };
await fs.writeFile(out('_includes/brand/logo-full.svg'), logoSvg({ vb: fullVb, inner: fullInner, full: true }));
await fs.writeFile(out('_includes/brand/logo-compact.svg'), logoSvg({ vb: compact.vb, inner: compact.inner }));
await fs.writeFile(out('_includes/brand/logo-compact-tagline.svg'), logoSvg({ vb: compactTagline.vb, inner: compactTagline.inner }));
const logoLightStatic = logoSvg({ vb: fullVb, inner: fullInner, colors: LIGHT });
await fs.writeFile(out('assets/brand/logo.svg'), logoLightStatic);
await fs.writeFile(out('assets/brand/logo-on-dark.svg'), logoSvg({ vb: fullVb, inner: fullInner, colors: DARK }));

/* ---------- 2. Favicons + OG ---------- */
// Square viewBox around the mark (house + sun)
const side = Math.max(markBox.w, markBox.h) + 8;
const markVb = [r(markBox.x + markBox.w / 2 - side / 2), r(markBox.y + markBox.h / 2 - side / 2), r(side), r(side)];
const markSvg = (colors) =>
  `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${markVb.join(' ')}" width="512" height="512">${recolor(markGroup, colors)}</svg>`;
const faviconSvg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${markVb.join(' ')}">
  <style>.i{fill:${C.ink}}.s{stroke:${C.ink}}@media (prefers-color-scheme:dark){.i{fill:${DARK.ink}}.s{stroke:${DARK.ink}}}</style>
  ${markGroup.replaceAll(`fill="${C.ink}"`, 'class="i"').replaceAll(`stroke="${C.ink}"`, 'class="s"')}
</svg>
`;
await fs.writeFile(out('assets/brand/favicon.svg'), faviconSvg);

/** Mark centred on a square background. */
async function squareIcon(size, file, { bg = '#FFFFFF', scale = 0.8 } = {}) {
  const h = Math.round(size * scale);
  const mark = await sharp(Buffer.from(markSvg(LIGHT)), { density: 300 }).resize({ height: h }).png().toBuffer();
  await sharp({ create: { width: size, height: size, channels: 4, background: bg } })
    .composite([{ input: mark, gravity: 'center' }])
    .png()
    .toFile(out('assets/brand', file));
}
await squareIcon(32, 'favicon-32.png', { bg: { r: 0, g: 0, b: 0, alpha: 0 }, scale: 1 });
await squareIcon(180, 'apple-touch-icon.png');
await squareIcon(192, 'icon-192.png');
await squareIcon(512, 'icon-512.png');
await squareIcon(512, 'icon-maskable-512.png', { scale: 0.6 });

// OG image 1200×630: logo on light background + hero photo
{
  const photo = await sharp(path.join(SRC_ASSETS, 'photo_2026-11-18 17.08.07.jpeg')).rotate()
    .resize(480, 630, { fit: 'cover', position: 'attention' }).toBuffer();
  const logo = await sharp(Buffer.from(logoLightStatic), { density: 300 }).resize({ width: 600 }).png().toBuffer();
  const bar = Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="720" height="630">
    <rect x="80" y="460" width="64" height="6" fill="${C.red}"/><rect x="152" y="460" width="32" height="6" fill="${C.blue}"/></svg>`);
  await sharp({ create: { width: 1200, height: 630, channels: 3, background: '#F6F8FB' } })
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

console.log('Brand assets ready.', { fullVb, compactVb, markVb, photos: Object.keys(photos).length });
