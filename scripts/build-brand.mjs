/**
 * One-off asset preparation. Run with `npm run brand` whenever files in /assets change.
 * Outputs are committed into /src, so the regular build does NOT depend on this script.
 *
 *  1. Outlines the logo lettering (the original SVGs use @import'ed Google Fonts, which browsers
 *     block inside <img>), producing:
 *       - src/_includes/brand/logo-full.svg / logo-compact.svg  → inline, themable via CSS classes
 *       - src/assets/brand/logo.svg / logo-on-dark.svg            → static, hard-coded colours
 *  2. Favicon set from the mark (SVG with dark-mode media query + PNG sizes) and an OG image.
 *  3. Copies the Onest variable font (latin + cyrillic) into src/assets/fonts.
 *  4. Copies portfolio photos from /assets into src/assets/img with readable names
 *     (auto-rotated, metadata stripped, max 2000px).
 */
import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import opentype from 'opentype.js';
import sharp from 'sharp';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const SRC_ASSETS = path.join(root, 'assets');
const out = (...p) => path.join(root, 'src', ...p);
const nm = (...p) => path.join(root, 'node_modules', ...p);

await Promise.all(
  ['_includes/brand', 'assets/brand', 'assets/fonts', 'assets/img'].map((d) => fs.mkdir(out(d), { recursive: true }))
);

/* ---------- 1. Logo ---------- */
const loadFont = async (p) => {
  const buf = await fs.readFile(p);
  return opentype.parse(buf.buffer.slice(buf.byteOffset, buf.byteOffset + buf.byteLength));
};
const bricolage = await loadFont(nm('@fontsource/bricolage-grotesque/files/bricolage-grotesque-latin-800-normal.woff'));
const fraunces = await loadFont(nm('@fontsource/fraunces/files/fraunces-latin-300-italic.woff'));

/** Lay out text glyph by glyph with kerning + letter-spacing (px), like SVG <text letter-spacing>. */
function textPath(font, text, x, y, size, letterSpacing = 0) {
  const glyphs = [...text].map((ch) => font.charToGlyph(ch));
  const scale = size / font.unitsPerEm;
  const p = new opentype.Path();
  let cx = x;
  glyphs.forEach((g, i) => {
    p.extend(g.getPath(cx, y, size));
    let adv = g.advanceWidth * scale;
    if (i < glyphs.length - 1) adv += font.getKerningValue(g, glyphs[i + 1]) * scale;
    cx += adv + letterSpacing;
  });
  return { d: p.toPathData(2), bbox: p.getBoundingBox() };
}

const green = textPath(bricolage, 'Green', 230, 100, 116, -4);
const comfort = textPath(bricolage, 'Comfort', 230, 204, 116, -4);
const tagline = textPath(fraunces, 'heating, water & fresh air', 232, 252, 28);

// Mark geometry (copied verbatim from assets/logo1/green-comfort-logo.svg)
const markInner = (c) => `
    <path class="${c.steam}" d="M78 29 C71 22 86 17 79 9" fill="none" stroke-width="5" stroke-linecap="round"${c.steamAttr}/>
    <rect class="${c.ink}" x="72" y="34" width="12" height="24" rx="2"${c.inkFill}/>
    <path class="${c.inkBoth}" d="M14 66 L56 30 L98 66 V104 Q98 110 92 110 H20 Q14 110 14 104 Z" stroke-width="6" stroke-linejoin="round"${c.inkBothAttr}/>
    <rect class="${c.accent}" x="45" y="72" width="22" height="22" rx="5"${c.accentAttr}/>
    <path class="${c.cross}" d="M56 72 V94 M45 83 H67" stroke-width="3"${c.crossAttr}/>`;

// Bounding boxes (mark: x 11..101, y 7..113 in local units → transformed)
const tx = (v) => (v + 4) * 1.9 - 10;
const ty = (v) => v * 1.9 + 31;
const markBox = { x1: tx(11), y1: ty(6), x2: tx(101), y2: ty(113) };
const pad = 4;
const boxOf = (parts) => {
  const x1 = Math.min(markBox.x1, ...parts.map((b) => b.x1)) - pad;
  const y1 = Math.min(markBox.y1, ...parts.map((b) => b.y1)) - pad;
  const x2 = Math.max(markBox.x2, ...parts.map((b) => b.x2)) + pad;
  const y2 = Math.max(markBox.y2, ...parts.map((b) => b.y2)) + pad;
  return [x1, y1, x2 - x1, y2 - y1].map((n) => Math.round(n));
};
const vbFull = boxOf([green.bbox, comfort.bbox, tagline.bbox]);
const vbCompact = boxOf([green.bbox, comfort.bbox]);

const themable = {
  steam: 'gc-logo__steam', steamAttr: '',
  ink: 'gc-logo__ink', inkFill: '',
  inkBoth: 'gc-logo__ink gc-logo__ink--stroke', inkBothAttr: '',
  accent: 'gc-logo__accent', accentAttr: '',
  cross: 'gc-logo__cross', crossAttr: '',
};
const fixed = (ink) => ({
  steam: '', steamAttr: ' stroke="#5AA9D6"',
  ink: '', inkFill: ` fill="${ink}"`,
  inkBoth: '', inkBothAttr: ` fill="${ink}" stroke="${ink}"`,
  accent: '', accentAttr: ' fill="#E8763A"',
  cross: '', crossAttr: ` stroke="${ink}"`,
});
const clean = (s) => s.replace(/ class=""/g, '');

function logoSvg({ vb, withTagline, colors }) {
  const mark = `<g transform="translate(-10 31) scale(1.9)"><g transform="translate(4 0)">${markInner(colors ? fixed(colors.ink) : themable)}
  </g></g>`;
  const word = colors
    ? `<path fill="${colors.green}" d="${green.d}"/><path fill="${colors.ink}" d="${comfort.d}"/>`
    : `<path class="gc-logo__green" d="${green.d}"/><path class="gc-logo__word" d="${comfort.d}"/>`;
  const tag = !withTagline ? '' : colors
    ? `<path fill="${colors.muted}" d="${tagline.d}"/>`
    : `<path class="gc-logo__tagline" d="${tagline.d}"/>`;
  const attrs = colors
    ? `xmlns="http://www.w3.org/2000/svg" viewBox="${vb.join(' ')}" width="${vb[2]}" height="${vb[3]}"`
    : `class="gc-logo${withTagline ? ' gc-logo--full' : ''}" xmlns="http://www.w3.org/2000/svg" viewBox="${vb.join(' ')}" width="${vb[2]}" height="${vb[3]}" aria-hidden="true" focusable="false"`;
  return clean(`<svg ${attrs}>${colors ? '<title>Green Comfort</title>' : ''}
  ${mark}
  ${word}${tag}
</svg>
`);
}

const LIGHT = { ink: '#1F4A3A', green: '#3E8A5F', muted: '#5B6F64' };
const DARK = { ink: '#F3EFE6', green: '#8FD3A6', muted: '#C9D6CF' };
await fs.writeFile(out('_includes/brand/logo-full.svg'), logoSvg({ vb: vbFull, withTagline: true }));
await fs.writeFile(out('_includes/brand/logo-compact.svg'), logoSvg({ vb: vbCompact, withTagline: false }));
const logoLightStatic = logoSvg({ vb: vbFull, withTagline: true, colors: LIGHT });
await fs.writeFile(out('assets/brand/logo.svg'), logoLightStatic);
await fs.writeFile(out('assets/brand/logo-on-dark.svg'), logoSvg({ vb: vbFull, withTagline: true, colors: DARK }));

/* ---------- 2. Favicons + OG ---------- */
const markSvg = (ink) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="8 4 96 112" width="96" height="112">${markInner(fixed(ink))}</svg>`;
const faviconSvg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="2 2 108 116">
  <style>.i{fill:#1F4A3A;stroke:#1F4A3A}.c{stroke:#1F4A3A}@media (prefers-color-scheme:dark){.i{fill:#F3EFE6;stroke:#F3EFE6}.c{stroke:#F3EFE6}}</style>
  <path d="M78 29 C71 22 86 17 79 9" fill="none" stroke="#5AA9D6" stroke-width="5" stroke-linecap="round"/>
  <rect class="i" x="72" y="34" width="12" height="24" rx="2" stroke-width="0"/>
  <path class="i" d="M14 66 L56 30 L98 66 V104 Q98 110 92 110 H20 Q14 110 14 104 Z" stroke-width="6" stroke-linejoin="round"/>
  <rect x="45" y="72" width="22" height="22" rx="5" fill="#E8763A"/>
  <path class="c" d="M56 72 V94 M45 83 H67" stroke-width="3"/>
</svg>
`;
await fs.writeFile(out('assets/brand/favicon.svg'), faviconSvg);

/** Mark centred on a square background. */
async function squareIcon(size, file, { bg = '#FAF8F3', ink = '#1F4A3A', scale = 0.7 } = {}) {
  const h = Math.round(size * scale);
  const mark = await sharp(Buffer.from(markSvg(ink)), { density: 600 }).resize({ height: h }).png().toBuffer();
  await sharp({ create: { width: size, height: size, channels: 4, background: bg } })
    .composite([{ input: mark, gravity: 'center' }])
    .png()
    .toFile(out('assets/brand', file));
}
await squareIcon(32, 'favicon-32.png', { bg: { r: 0, g: 0, b: 0, alpha: 0 }, scale: 0.94 });
await squareIcon(180, 'apple-touch-icon.png');
await squareIcon(192, 'icon-192.png');
await squareIcon(512, 'icon-512.png');
await squareIcon(512, 'icon-maskable-512.png', { scale: 0.55 });

// OG image 1200×630: logo on warm paper + hero photo
{
  const photo = await sharp(path.join(SRC_ASSETS, 'photo_2026-11-18 17.08.07.jpeg')).rotate()
    .resize(480, 630, { fit: 'cover', position: 'attention' }).toBuffer();
  const logo = await sharp(Buffer.from(logoLightStatic), { density: 300 }).resize({ width: 600 }).png().toBuffer();
  const bar = Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="720" height="630">
    <rect x="80" y="440" width="64" height="6" fill="#E8763A"/><rect x="152" y="440" width="32" height="6" fill="#5AA9D6"/></svg>`);
  await sharp({ create: { width: 1200, height: 630, channels: 3, background: '#FAF8F3' } })
    .composite([{ input: logo, left: 70, top: 170 }, { input: bar, left: 0, top: 0 }, { input: photo, left: 720, top: 0 }])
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

console.log('Brand assets ready.', { vbFull, vbCompact, photos: Object.keys(photos).length });
