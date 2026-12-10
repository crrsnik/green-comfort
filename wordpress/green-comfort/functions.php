<?php
/**
 * Green Comfort theme bootstrap.
 *
 * Content model
 *   - Home page (template "Home", one translation per language): hero, section headings, advantages, steps — SCF fields.
 *   - Services: `gc_service` post type, one post per service and language.
 *   - Company data, clients: options page "Green Comfort" (shared by all languages).
 *   - UI strings (labels, form, aria): Polylang → Languages → Translations; defaults in inc/strings.json.
 *   - Contact form: REST endpoint, requests saved as `gc_request` posts and emailed to the company.
 */

defined( 'ABSPATH' ) || exit;

define( 'GC_DIR', get_template_directory() );
define( 'GC_URI', get_template_directory_uri() );

foreach ( [ 'helpers', 'strings', 'setup', 'post-types', 'fields', 'assets', 'contact', 'seo', 'security' ] as $gc_file ) {
	require_once GC_DIR . "/inc/{$gc_file}.php";
}
