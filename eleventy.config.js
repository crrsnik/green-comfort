import fs from 'node:fs';
import path from 'node:path';
import { eleventyImageTransformPlugin } from '@11ty/eleventy-img';

/** CSS source files, in cascade order. Concatenated into one /assets/css/main.css at build time. */
const CSS_FILES = [
  'tokens.css',
  'base.css',
  'sections/header.css',
  'sections/hero.css',
  'sections/services.css',
  'sections/service-detail.css',
  'sections/carousel.css',
  'sections/why-us.css',
  'sections/process.css',
  'sections/contact.css',
  'sections/footer.css',
  'sections/legal.css',
];

export default function (eleventyConfig) {
  /* Responsive images: every <img src="assets/img/…"> in templates becomes <picture> with WebP + JPEG
     in several widths, and width/height attributes (no layout shift). */
  eleventyConfig.addPlugin(eleventyImageTransformPlugin, {
    formats: ['avif', 'webp', 'jpeg'],
    widths: [480, 800, 1200, 1600, 'auto'],
    urlPath: '/assets/img/',
    outputDir: './_site/assets/img/',
    htmlOptions: {
      imgAttributes: { loading: 'lazy', decoding: 'async' },
      pictureAttributes: {},
    },
    sharpJpegOptions: { quality: 78, mozjpeg: true },
    sharpWebpOptions: { quality: 70 },
    sharpAvifOptions: { quality: 52, effort: 4 },
  });

  eleventyConfig.addPassthroughCopy({ 'src/assets/fonts': 'assets/fonts' });
  eleventyConfig.addPassthroughCopy({ 'src/assets/brand': 'assets/brand' });
  eleventyConfig.addPassthroughCopy({ 'src/assets/js': 'assets/js' });
  eleventyConfig.addPassthroughCopy({ 'src/assets/brand/favicon.svg': 'favicon.svg' });

  eleventyConfig.addWatchTarget('src/assets/css/');

  /* Single CSS bundle (fewer requests). Source stays split per section for WordPress enqueueing. */
  eleventyConfig.addGlobalData('cssBundle', () => {
    const dir = path.resolve('src/assets/css');
    return CSS_FILES.map(
      (f) =>
        `/* ${f} */\n` +
        fs.readFileSync(path.join(dir, f), 'utf8')
          .replace(/\/\*[\s\S]*?\*\//g, '') // strip comments
          .replace(/\n\s*\n/g, '\n')
    ).join('\n');
  });

  /* Typography: non-breaking spaces per language.
     RU: after 1–2-letter words, before em dashes, between number and %.
     FR: narrow NBSP before ; : ! ? % and inside « ».
     PT: NBSP between number and % / €, before em dashes. */
  eleventyConfig.addFilter('typo', (str, lang) => {
    if (typeof str !== 'string') return str;
    const NBSP = ' ';
    const NNBSP = ' ';
    let s = str;
    if (lang === 'ru') {
      s = s.replace(/(^|[\s(«])([А-Яа-яЁё]{1,2})\s+/g, `$1$2${NBSP}`);
      s = s.replace(/(^|[\s(«])([А-Яа-яЁё]{1,2})\s+/g, `$1$2${NBSP}`); // second pass for chains: «и в доме»
      s = s.replace(/\s+—/g, `${NBSP}—`);
      s = s.replace(/(\d)\s+%/g, `$1${NBSP}%`);
    } else if (lang === 'fr') {
      s = s.replace(/\s+([;:!?%»])/g, `${NNBSP}$1`);
      s = s.replace(/«\s+/g, `«${NNBSP}`);
      s = s.replace(/(\d)\s+(h|€)/g, `$1${NBSP}$2`);
      s = s.replace(/\s+—/g, `${NBSP}—`);
    } else if (lang === 'pt') {
      s = s.replace(/(\d)\s+(%|€)/g, `$1${NBSP}$2`);
      s = s.replace(/\s+—/g, `${NBSP}—`);
    }
    return s;
  });

  /* "Photo {n} of {total}" style interpolation for UI strings. */
  eleventyConfig.addFilter('fmt', (str, vars = {}) =>
    String(str).replace(/\{(\w+)\}/g, (m, k) => (k in vars ? vars[k] : m))
  );

  eleventyConfig.addFilter('pad2', (n) => String(n).padStart(2, '0'));
  eleventyConfig.addFilter('json', (v) => JSON.stringify(v).replace(/</g, '\\u003c'));

  /* Absolute URL for a language page. */
  eleventyConfig.addFilter('langUrl', (code, languages, absolute = false, siteUrl = '') => {
    const l = languages.find((x) => x.code === code);
    const p = l ? l.path : '/';
    return absolute ? siteUrl.replace(/\/$/, '') + p : p;
  });

  eleventyConfig.addShortcode('year', () => String(new Date().getFullYear()));
  eleventyConfig.addGlobalData('buildId', () => Date.now().toString(36));

  /* schema.org HVACBusiness per language (in WordPress: output from functions.php or an SEO plugin). */
  eleventyConfig.addFilter('jsonLd', (site, t, lang, services) => {
    const base = site.url.replace(/\/$/, '');
    const social = Object.entries(site.social).filter(([k, v]) => !k.startsWith('_') && v).map(([, v]) => v);
    const data = {
      '@context': 'https://schema.org',
      '@type': 'HVACBusiness',
      '@id': `${base}/#business`,
      name: site.name,
      url: base + lang.path,
      description: t.meta.description,
      inLanguage: lang.code,
      telephone: site.phone.href,
      email: site.email,
      image: `${base}/assets/brand/og-image.jpg`,
      logo: `${base}/assets/brand/logo.svg`,
      address: {
        '@type': 'PostalAddress',
        streetAddress: site.address.street,
        postalCode: site.address.postalCode,
        addressLocality: site.address.city,
        ...(site.address.region ? { addressRegion: site.address.region } : {}),
        addressCountry: site.address.country,
      },
      openingHours: site.hours.schema,
      areaServed: site.areaServed,
      ...(social.length ? { sameAs: social } : {}),
      hasOfferCatalog: {
        '@type': 'OfferCatalog',
        name: t.services.title,
        itemListElement: services.map((s) => ({
          '@type': 'Offer',
          itemOffered: { '@type': 'Service', name: s.title[lang.code], description: s.short[lang.code] },
        })),
      },
    };
    return JSON.stringify(data, null, 2).replace(/</g, '\\u003c');
  });

  return {
    dir: { input: 'src', includes: '_includes', data: '_data', output: '_site' },
    templateFormats: ['njk'],
    htmlTemplateEngine: 'njk',
  };
}
