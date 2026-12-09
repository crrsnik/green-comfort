# Green Comfort — one-page website

A static one-page site in four languages (FR default, EN, RU, PT) with light and dark themes. It is built with **Eleventy 3 + Nunjucks**, plain CSS and vanilla JS, and is structured to map 1:1 onto a future WordPress theme.

| URL | Language |
|---|---|
| `/` | Français (default, `x-default`) |
| `/en/` | English |
| `/ru/` | Русский |
| `/pt/` | Português |

Each language is real, pre-rendered HTML with its own `<html lang>`, `<title>`, meta description, Open Graph tags, `hreflang` alternates and `HVACBusiness` JSON-LD.

---

## Run & build

Requires Node 18+.

```bash
npm install
npm run dev      # dev server with live reload → http://localhost:8080
npm run build    # production build → _site/
npm run brand    # only when files in /assets change (see below)
```

> ⚠️ `npm run dev` also writes into `_site/`, but in dev mode images are served on demand by the dev server (`/.11ty/image/…` URLs). **Always run `npm run build` before deploying.**

`_site/` is a plain static folder, so you can upload it to any host (Netlify, Cloudflare Pages, OVH, nginx…).
For best performance, turn on **gzip/brotli** and **long cache headers** for `/assets/*`. Asset URLs are versioned, so long caching is safe.

### `npm run brand` (one-off asset preparation)

`scripts/build-brand.mjs` reads the original files in `/assets` and writes its results into `src/`. The regular build doesn't need to run it again. It:

- **builds the logo set from `assets/<dir>/<name>-light-horizontal.svg`**, as set in the `LOGO` block at the top of the script (this branch: `assets/logo3/green-comfort-green-*`). Lettering is already outlined. The logo colours are swapped for CSS classes (`.gc-logo__ink`, `__green`, `__word`, `__warm`, `__cool` in `base.css`), so the inline logos switch with the theme; the dark-theme colours are read from the matching `-dark-horizontal.svg`. It produces:
  - `src/_includes/brand/logo-compact.svg`: header lockup, the house mark with "Green" / "Comfort" on two lines
  - `src/_includes/brand/logo-compact-tagline.svg`: footer lockup, the same with the tagline as a third line
  - `src/_includes/brand/logo-full.svg`: the full horizontal logo with the tagline (not used on the page at the moment)
  - `src/assets/brand/logo.svg` and `logo-on-dark.svg`: static versions for use elsewhere
- creates the favicon set from `<name>-light-icon.svg` and the app icons from `<name>-light-app-icon.svg` (`favicon.svg` with a dark-mode variant, plus PNGs at 32, 180, 192 and 512 px) and `og-image.jpg` (1200×630)
- copies the **Onest** variable font (Latin + Cyrillic, OFL licence) into `src/assets/fonts/`
- copies the portfolio photos into `src/assets/img/` with readable names (`heating-01.jpg` …). The photos are auto-rotated and their metadata is stripped.

**To change carousel photos:** add or replace files in `src/assets/img/`, then list them in `src/_data/services.json`. You can also add them to the mapping in `build-brand.mjs`.

---

## Folder structure

```
assets/                         original brand files and photos (source, not published)
scripts/build-brand.mjs         asset preparation (see above)
eleventy.config.js              image pipeline, CSS bundle, filters (typography, JSON-LD)
src/
├── index.njk                   one template → 4 language pages (pagination over languages.json)
├── _data/
│   ├── site.json               ← company contacts, form endpoint, social links (PLACEHOLDERS)
│   ├── languages.json          language list: code, label, URL path, OG locale
│   ├── services.json           services: slug, icon, title/short/body/bullets per language, photos with alt per language
│   └── i18n/{fr,en,ru,pt}.json UI strings + all section copy
├── _includes/
│   ├── layouts/base.njk        <head> (meta, hreflang, OG, JSON-LD, theme script) + <body> wrapper
│   ├── sections/               header · hero · services · service-detail · why-us · process · contact · footer
│   ├── partials/               carousel · lang-switcher · lang-menu · icons (SVG sprite) · macros
│   └── brand/                  generated inline logos
├── assets/
│   ├── css/tokens.css          colour/typography/spacing tokens, light + dark themes
│   ├── css/base.css            fonts, reset, typography, buttons, shared components
│   ├── css/sections/*.css      one file per section (BEM)
│   ├── css/main.css.njk        bundles the files above into /assets/css/main.css
│   ├── js/                     theme · nav · i18n-switcher · carousel · form (ES modules, no dependencies)
│   ├── img/  fonts/  brand/
├── robots.txt.njk · sitemap.xml.njk (with hreflang) · site.webmanifest.njk
```

### Conventions

- **No hardcoded text in templates.** Every string comes from `i18n/*.json`, `services.json` or `site.json`.
- **Adding a 4th service only needs a data edit.** Add an object to `services.json` (and photos to `src/assets/img/`). The overview card, detail section, carousel, footer link, form `<select>` option and JSON-LD offer are all generated from that object. Available icons: `heat-pump`, `plumbing`, `ventilation` (add more symbols in `partials/icons.njk`).
- **BEM class names, no inline styles in the markup.** Colours only come from tokens in `tokens.css`.
- **Section ids are the same in every language** (`#services`, `#heating`, `#plumbing`, `#ventilation`, `#why-us`, `#process`, `#contact`). The language switcher appends the current section, so the reader stays in the same place.
- **Typography filter `typo(lang)`:**
  - RU: non-breaking spaces after one- and two-letter words, before "—" and in "60–70 %"
  - FR: narrow non-breaking spaces before `; : ! ? %` and inside « »
  - PT: non-breaking spaces before "—" and between a number and `%` / `€`
- **Images:** in templates, write a plain `<img src="/assets/img/x.jpg" alt sizes>`. `@11ty/eleventy-img` turns it into a `<picture>` with AVIF, WebP and JPEG at 480, 800, 1200, 1600 px and the original width, and sets `width`/`height` to avoid layout shift. Images are lazy by default; the hero is eager.
- **CSS bundle:** the CSS is inlined into `<head>` (about 8 KB gzipped) to avoid a render-blocking request. It is also published as `/assets/css/main.css`. The order of files is set in `CSS_FILES` in `eleventy.config.js`.

### Theme

- **Default:** follows `prefers-color-scheme`. The toggle button saves the choice to `localStorage` (`gc-theme`).
- **No flash of the wrong theme:** a tiny inline script in `<head>` sets `data-theme` before first paint.
- **Without JS:** the dark tokens apply through a media query.
- **Logo:** the inline SVG uses `--logo-*` tokens, so it changes colour with the theme.

### Contact form

- **Markup:** a standard `<form method="POST" action="{{ site.form.endpoint }}">`, so it also works without JS.
- **With JS (`form.js`):**
  - inline validation, with messages per language from `data-msg-*` attributes
  - error summary, with focus moved to the first invalid field
  - AJAX submit with `Accept: application/json`, then a success or error state
- **Anti-spam:** a honeypot field named `_gotcha` (Formspree's convention).
- **Required fields:** name, phone, service and consent. Email and message are optional.
- **"Discuss your project" links** in each service section pre-select that service in the form.

**To set up the endpoint:**
1. Create a form on [formspree.io](https://formspree.io).
2. Copy its URL (`https://formspree.io/f/xxxxxxx`) into `site.json` → `form.endpoint`.
3. In Formspree, add your domain to the allowed origins.

Any other service that accepts a POST of `FormData` and returns a 2xx status also works (Getform, Basin, a custom endpoint).

---

## WordPress migration map

Suggested stack:
- a classic theme (PHP templates)
- **ACF Pro**
- **Polylang**: languages FR (default), EN, RU, PT, with URL format `/`, `/en/`, `/ru/`, `/pt/`
- **Contact Form 7** or **WPForms**

### Templates

| Eleventy | WordPress |
|---|---|
| `_includes/layouts/base.njk` (`<head>` … `<body>`) | `header.php` (`wp_head()`, the theme inline script, preload) and `footer.php` (`wp_footer()`) |
| `index.njk` (section order) | `front-page.php` calling `get_template_part('template-parts/…')` |
| `sections/header.njk` | `template-parts/header.php`. Nav = `wp_nav_menu(['theme_location' => 'primary'])` with anchor links |
| `sections/hero.njk` | `template-parts/hero.php` |
| `sections/services.njk` | `template-parts/services.php`. `WP_Query` over the `service` CPT, ordered by `menu_order` |
| `sections/service-detail.njk` | `template-parts/service-detail.php`. Same loop, `$args['index']` for alternating left/right |
| `partials/carousel.njk` | `template-parts/carousel.php`. ACF gallery, `wp_get_attachment_image()` (WP adds `srcset`/`sizes`) |
| `sections/why-us.njk` | `template-parts/why-us.php` |
| `sections/process.njk` | `template-parts/process.php` |
| `sections/contact.njk` | `template-parts/contact.php`. Swap `<form>` for `do_shortcode('[contact-form-7 id="…"]')` |
| `sections/footer.njk` | `template-parts/footer.php`. `wp_nav_menu('footer')` + options |
| `partials/lang-switcher.njk` | `template-parts/lang-switcher.php` using `pll_the_languages(['raw' => 1])` (inline list: mobile menu, footer) |
| `partials/lang-menu.njk` | `template-parts/lang-menu.php`, same `pll_the_languages(['raw' => 1])` data rendered as a `<details>` dropdown (desktop header) |
| `partials/icons.njk` | `template-parts/icons.php` (sprite, output once after `<body>`) |
| `partials/macros.njk` → `icon()` | `inc/template-tags.php` → `gc_icon($name, $class)` |

### Data

| Eleventy data | WordPress |
|---|---|
| `privacy.json` | Privacy policy text per language, rendered by `src/privacy.njk` at `/privacy/`, `/en/privacy/`, `/ru/privacy/`, `/pt/privacy/`. In WordPress: a regular page per language. |
| `site.json` | **ACF Options page** "Company" with fields: `phone_display`, `phone_href`, `email`, `address_street`, `address_postal_code`, `address_city`, `address_country`, `opening_hours` (text, translatable), `opening_hours_schema`, `area_served`, `social_*` (URL), `form_endpoint`. Privacy link → `get_privacy_policy_url()` |
| `languages.json` | Polylang languages settings |
| `i18n/*.json` → `ui.*` (skip link, menu labels, theme toggle, carousel labels, form labels and errors) | **Polylang strings**: `pll_register_string('gc', 'Skip to content', 'Green Comfort')`, output with `pll__()`. Group: "Green Comfort UI" |
| `i18n/*.json` → `meta.*` | Front page SEO title and description (Yoast / Rank Math), translated per language |
| `i18n/*.json` → `hero.*` | ACF group `hero` on the front page: `eyebrow`, `title`, `lead`, `cta_label`, `call_prefix`, `facts` (repeater: `text`), `image` (image). Translated per language through Polylang's page translations |
| `i18n/*.json` → `services.*` (section head) | ACF fields on the front page: `services_eyebrow`, `services_title`, `services_intro`, `services_more_label` |
| `i18n/*.json` → `why.*` | ACF on the front page: `why_eyebrow`, `why_title`, `why_items` (repeater: `icon` select, `title`, `text`) |
| `i18n/*.json` → `process.*` | ACF on the front page: `process_eyebrow`, `process_title`, `process_steps` (repeater: `title`, `text`) |
| `i18n/*.json` → `contact.*` | ACF on the front page: `contact_eyebrow`, `contact_title`, `contact_lead`, `contact_free_note`, `form_title`. Form labels and messages live in CF7/WPForms (one form per language) |
| `i18n/*.json` → `footer.*` | ACF Options (translatable through Polylang) or Polylang strings |
| `services.json` | **Custom Post Type `service`** (`show_in_rest`, `supports: title, page-attributes`), translated with Polylang. Field mapping below |

**`services.json` → CPT `service` fields**

| JSON | WordPress |
|---|---|
| `slug` | post slug. Keep `heating` / `plumbing` / `ventilation` in **every** language (the anchors must match), or add an ACF `anchor` text field |
| `title[lang]` | post title |
| `short[lang]` | ACF `short_text` (textarea) |
| `body[lang][]` | ACF `body` (WYSIWYG, or a repeater of paragraphs) |
| `bullets[lang][]` | ACF `bullets` (repeater: `text`) |
| `icon` | ACF `icon` (select: `heat-pump`, `plumbing`, `ventilation`, …) |
| `images[]` | ACF `gallery`. `images[].alt[lang]` becomes the attachment **alt text** (Polylang can translate media) |
| array order | `menu_order` |

### Assets

| Eleventy | WordPress |
|---|---|
| `assets/css/tokens.css`, `base.css`, `sections/*.css` | `wp_enqueue_style()` in that order (see `CSS_FILES`), or inline the bundle with `wp_add_inline_style()` |
| `assets/js/*.js` | `wp_enqueue_script_module()` (WP 6.5+), one per file. They have no dependencies |
| `assets/fonts/*.woff2` | theme `assets/fonts/`, plus a `<link rel="preload">` in `wp_head` |
| `assets/brand/*` | theme assets. Set the Site Icon from `icon-512.png` |
| JSON-LD (`jsonLd` filter in `eleventy.config.js`) | output in `wp_head` from ACF options, or use Rank Math's "Local Business" schema |
| `sitemap.xml`, `robots.txt`, `hreflang` | Polylang + Yoast/Rank Math generate them |

### CF7 / WPForms styling

Wrap each field in `<div class="field">`. Give inputs the class `field__input` and labels `field__label`. Map the plugin's validation message to `.field__error`, or add one CSS rule targeting `.wpcf7-not-valid-tip`.

The `.contact__form-card` wrapper styling then applies unchanged.

---

## Quality notes

- **Lighthouse** (local, gzip on):
  - mobile: performance 94–95, accessibility 100, best practices 100, SEO 100
  - desktop: 100 / 100 / 100 / 100
- **Accessibility:**
  - skip link and visible focus rings
  - burger menu with `aria-expanded`; Esc closes it and returns focus
  - carousel: role, roledescription, labelled slides, a live region, and arrow/Home/End keys
  - form: `aria-invalid` and `aria-describedby`
  - `prefers-reduced-motion` turns off smooth scrolling and the reveal animation
- **Colour contrast** (WCAG AA) was checked for both themes. Text is 4.9:1 or higher, and form-control borders are 3:1 or higher.
- **Responsive** from 360 px, with no horizontal scroll. The layout is mobile-first.
