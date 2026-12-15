<?php
/**
 * Imports the static site content (src/_data, src/assets/img) into the local WordPress.
 *
 *   npm run wp:import          (= tools/wp eval-file scripts/wp-import.php <repo root>)
 *
 * Safe to re-run: everything it created before (marked with _gc_import) is deleted first.
 * What it sets up:
 *   - Polylang: FR (default, no prefix), EN, RU, PT; services and media translatable
 *   - Home page per language (template "Home") with all section fields, set as the front page
 *   - Services (gc_service) per language with photo galleries; photos get alt text per language
 *   - Privacy policy page per language, set as the WordPress privacy page
 *   - Options "Green Comfort": company data, opening hours, clients
 *   - Polylang string translations for the UI strings (from inc/strings.json)
 *
 * @var array $args WP-CLI positional args: [0] = repository root
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/post.php';

$root = rtrim( $args[0] ?? getcwd(), '/' );
$data = static fn( $file ) => json_decode( (string) file_get_contents( "$root/src/_data/$file" ), true );

$languages = $data( 'languages.json' );
$site      = $data( 'site.json' );
$services  = $data( 'services.json' );
$clients   = $data( 'clients.json' );
$privacy   = $data( 'privacy.json' );
$i18n      = [];
foreach ( $languages as $l ) {
	$i18n[ $l['code'] ] = $data( "i18n/{$l['code']}.json" );
}
$codes = array_column( $languages, 'code' );

$log = static fn( $msg ) => WP_CLI::log( $msg );
$key = static fn( $group, $name ) => "field_gc_{$group}_{$name}";

if ( ! function_exists( 'PLL' ) || ! function_exists( 'update_field' ) ) {
	WP_CLI::error( 'Polylang and Secure Custom Fields must be active.' );
}

/* ---------- 0. Clean previous import + WordPress sample content ---------- */
$old = get_posts(
	[
		'post_type'      => [ 'page', 'gc_service', 'attachment', 'post' ],
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'meta_key'       => '_gc_import',
		'fields'         => 'ids',
		'lang'           => '',
	]
);
foreach ( $old as $id ) {
	wp_delete_post( $id, true );
}
$sample = $GLOBALS['wpdb']->get_col(
	"SELECT ID FROM {$GLOBALS['wpdb']->posts} WHERE post_type IN ('post','page') AND post_name IN ('hello-world','sample-page','privacy-policy')"
);
foreach ( $sample as $id ) {
	wp_delete_post( (int) $id, true );
}
$log( 'Cleaned ' . count( $old ) . ' previously imported items.' );

/* ---------- 1. Site settings ---------- */
update_option( 'blogname', $site['name'] );
update_option( 'blogdescription', $i18n['fr']['footer']['tagline'] );
update_option( 'timezone_string', 'Europe/Zurich' );
update_option( 'date_format', 'j F Y' );
update_option( 'WPLANG', 'fr_FR' );
update_option( 'permalink_structure', '/%postname%/' );
update_option( 'default_comment_status', 'closed' );
update_option( 'default_ping_status', 'closed' );
update_option( 'blog_public', '0' ); // local / staging: keep search engines away until launch

/* ---------- 2. Polylang languages and options ---------- */
$model = PLL()->model;
foreach ( $languages as $i => $l ) {
	if ( ! $model->get_language( $l['code'] ) ) {
		$res = $model->languages->add(
			[
				'locale'     => 'en' === $l['code'] ? 'en_GB' : $l['locale'],
				'slug'       => $l['code'],
				'name'       => $l['name'],
				'term_group' => $i,
			]
		);
		if ( is_wp_error( $res ) ) {
			WP_CLI::error( "Language {$l['code']}: " . $res->get_error_message() );
		}
	}
}
$opts = PLL()->options;
$opts->set( 'default_lang', 'fr' );
$opts->set( 'hide_default', true );
$opts->set( 'force_lang', 1 );
$opts->set( 'rewrite', true );
$opts->set( 'browser', false );
$opts->set( 'redirect_lang', true ); // language home = /en/, not /en/home-en/
$opts->set( 'media_support', true );
$opts->set( 'post_types', [ 'gc_service' ] );
$opts->save();
$model->clean_languages_cache();
$log( 'Polylang: ' . implode( ', ', $codes ) );

/* ---------- 3. Media ---------- */
$upload = static function ( string $file, string $alt, string $lang ) use ( $log ) {
	$tmp = wp_tempnam( basename( $file ) );
	copy( $file, $tmp );
	$id = media_handle_sideload( [ 'name' => basename( $file ), 'tmp_name' => $tmp ], 0 );
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( basename( $file ) . ': ' . $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_gc_import', 1 );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	pll_set_post_language( $id, $lang );
	return $id;
};

/** Upload once (FR) and create media translations with alt text per language. Returns [lang => id]. */
$upload_translated = static function ( string $file, array $alts ) use ( $upload, $codes, $model ) {
	$ids = [ 'fr' => $upload( $file, $alts['fr'] ?? '', 'fr' ) ];
	if ( ! $ids['fr'] ) {
		return [];
	}
	foreach ( $codes as $code ) {
		if ( 'fr' === $code ) {
			continue;
		}
		$tr = $model->post->create_media_translation( $ids['fr'], $code );
		if ( $tr ) {
			update_post_meta( $tr, '_wp_attachment_image_alt', $alts[ $code ] ?? '' );
			update_post_meta( $tr, '_gc_import', 1 );
			$ids[ $code ] = $tr;
		}
	}
	return $ids;
};

$hero_alts = array_map( static fn( $t ) => $t['hero']['imageAlt'], $i18n );
$hero_ids  = $upload_translated( "$root/src/assets/img/hero.jpg", $hero_alts );

$gallery = []; // slug => lang => [ids]
foreach ( $services as $s ) {
	foreach ( $s['images'] as $img ) {
		$ids = $upload_translated( "$root/src/assets/img/{$img['src']}", $img['alt'] );
		foreach ( $ids as $code => $id ) {
			$gallery[ $s['slug'] ][ $code ][] = $id;
		}
	}
}
$log( 'Media: hero + ' . array_sum( array_map( static fn( $s ) => count( $s['images'] ), $services ) ) . ' service photos (× ' . count( $codes ) . ' languages)' );

/* ---------- 4. Services ---------- */
$service_ids = [];
foreach ( $services as $order => $s ) {
	$tr = [];
	foreach ( $codes as $code ) {
		$id = wp_insert_post(
			[
				'post_type'   => 'gc_service',
				'post_status' => 'publish',
				'post_title'  => $s['title'][ $code ],
				'post_name'   => sanitize_title( $s['title'][ $code ] ),
				'menu_order'  => $order,
				'meta_input'  => [ '_gc_import' => 1 ],
			]
		);
		pll_set_post_language( $id, $code );
		update_field( $key( 'service', 'anchor' ), $s['slug'], $id );
		update_field( $key( 'service', 'icon' ), $s['icon'], $id );
		update_field( $key( 'service', 'short' ), $s['short'][ $code ], $id );
		update_field( $key( 'service', 'body' ), implode( "\n\n", $s['body'][ $code ] ), $id );
		update_field( $key( 'service', 'bullets' ), array_map( static fn( $b ) => [ 'text' => $b ], $s['bullets'][ $code ] ), $id );
		update_field( $key( 'service', 'gallery' ), $gallery[ $s['slug'] ][ $code ] ?? [], $id );
		$tr[ $code ] = $id;
	}
	pll_save_post_translations( $tr );
	$service_ids[ $s['slug'] ] = $tr;
}
$log( 'Services: ' . implode( ', ', array_keys( $service_ids ) ) );

/* ---------- 5. Home pages ---------- */
$home_titles = [ 'fr' => 'Accueil', 'en' => 'Home', 'ru' => 'Главная', 'pt' => 'Início' ];
$home        = [];
foreach ( $codes as $code ) {
	$t  = $i18n[ $code ];
	$id = wp_insert_post(
		[
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => $home_titles[ $code ] ?? 'Home',
			'post_name'   => sanitize_title( ( $home_titles[ $code ] ?? 'home' ) . '-' . $code ),
			'meta_input'  => [ '_gc_import' => 1, '_wp_page_template' => 'page-home.php' ],
		]
	);
	pll_set_post_language( $id, $code );
	$h      = static fn( $n ) => $key( 'home', $n );
	$fields = [
		'hero_eyebrow'      => $t['hero']['eyebrow'],
		'hero_title'        => $t['hero']['title'],
		'hero_lead'         => $t['hero']['lead'],
		'hero_cta'          => $t['hero']['cta'],
		'hero_call_prefix'  => $t['hero']['callPrefix'],
		'hero_facts'        => array_map( static fn( $f ) => [ 'text' => $f ], $t['hero']['facts'] ),
		'hero_image'        => $hero_ids[ $code ] ?? 0,
		'services_eyebrow'  => $t['services']['eyebrow'],
		'services_title'    => $t['services']['title'],
		'services_intro'    => $t['services']['intro'],
		'why_eyebrow'       => $t['why']['eyebrow'],
		'why_title'         => $t['why']['title'],
		'why_items'         => array_map( static fn( $w ) => [ 'icon' => $w['icon'], 'title' => $w['title'], 'text' => $w['text'] ], $t['why']['items'] ),
		'clients_eyebrow'   => $t['why']['clients']['eyebrow'],
		'clients_text'      => $t['why']['clients']['text'],
		'process_eyebrow'   => $t['process']['eyebrow'],
		'process_title'     => $t['process']['title'],
		'process_steps'     => array_map( static fn( $p ) => [ 'title' => $p['title'], 'text' => $p['text'] ], $t['process']['steps'] ),
		'contact_eyebrow'   => $t['contact']['eyebrow'],
		'contact_title'     => $t['contact']['title'],
		'contact_lead'      => $t['contact']['lead'],
		'contact_free_note' => $t['contact']['freeNote'],
		'seo_title'         => $t['meta']['title'],
		'seo_description'   => $t['meta']['description'],
	];
	foreach ( $fields as $name => $value ) {
		update_field( $h( $name ), $value, $id );
	}
	$home[ $code ] = $id;
}
pll_save_post_translations( $home );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home['fr'] );
$log( 'Home pages: ' . implode( ', ', array_keys( $home ) ) );

/* ---------- 6. Privacy policy pages ---------- */
$addr = static function ( $code ) use ( $site ) {
	$a = $site['address'];
	return "{$a['street']}, {$a['postalCode']} {$a['city']}, " . ( $a['countryName'][ $code ] ?? '' );
};
$block = static fn( $name, $html, $attrs = '' ) => "<!-- wp:$name$attrs -->\n$html\n<!-- /wp:$name -->\n\n";
$privacy_slugs = [ 'fr' => 'politique-de-confidentialite', 'en' => 'privacy-policy', 'ru' => 'politika-konfidencialnosti', 'pt' => 'politica-de-privacidade' ];
$priv          = [];
foreach ( $codes as $code ) {
	$p    = $privacy[ $code ];
	$vars = [
		'{company}' => $site['name'],
		'{address}' => esc_html( $addr( $code ) ),
		'{email}'   => '<a href="mailto:' . esc_attr( $site['email'] ) . '">' . esc_html( $site['email'] ) . '</a>',
		'{phone}'   => '<a href="tel:' . esc_attr( $site['phone']['href'] ) . '">' . esc_html( $site['phone']['display'] ) . '</a>',
	];
	$fill    = static fn( $s ) => strtr( $s, $vars );
	$content = $block( 'paragraph', '<p>' . esc_html( $p['intro'] ) . '</p>' );
	foreach ( $p['sections'] as $s ) {
		$content .= $block( 'heading', '<h2 class="wp-block-heading" id="' . esc_attr( $s['id'] ) . '">' . esc_html( $s['title'] ) . '</h2>', ' {"anchor":"' . $s['id'] . '"}' );
		foreach ( $s['paragraphs'] ?? [] as $para ) {
			$content .= $block( 'paragraph', '<p>' . $fill( $para ) . '</p>' );
		}
		if ( ! empty( $s['list'] ) ) {
			$items = implode( '', array_map( static fn( $li ) => $block( 'list-item', '<li>' . $fill( $li ) . '</li>' ), $s['list'] ) );
			$content .= $block( 'list', "<ul class=\"wp-block-list\">$items</ul>" );
		}
		foreach ( $s['after'] ?? [] as $para ) {
			$content .= $block( 'paragraph', '<p>' . $fill( $para ) . '</p>' );
		}
	}
	$id = wp_insert_post(
		[
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $p['title'],
			'post_name'    => $privacy_slugs[ $code ] ?? 'privacy-' . $code,
			'post_excerpt' => $p['description'],
			'post_content' => $content,
			'meta_input'   => [ '_gc_import' => 1 ],
		]
	);
	pll_set_post_language( $id, $code );
	$priv[ $code ] = $id;
}
pll_save_post_translations( $priv );
update_option( 'wp_page_for_privacy_policy', $priv['fr'] );
$log( 'Privacy pages: ' . implode( ', ', array_keys( $priv ) ) );

/* ---------- 7. Options: company + clients ---------- */
$c  = static fn( $n ) => $key( 'company', $n );
$a  = $site['address'];
$hours = [];
foreach ( $codes as $code ) {
	$hours[ $code ] = $site['hours'][ $code ] ?? '';
}
update_field( $c( 'phone_display' ), $site['phone']['display'], 'option' );
update_field( $c( 'phone_href' ), $site['phone']['href'], 'option' );
update_field( $c( 'email' ), $site['email'], 'option' );
update_field( $c( 'gtm_id' ), $site['gtm'] ?? '', 'option' );
update_field( $c( 'street' ), $a['street'], 'option' );
update_field( $c( 'postal_code' ), $a['postalCode'], 'option' );
update_field( $c( 'city' ), $a['city'], 'option' );
update_field( $c( 'region' ), $a['region'], 'option' );
update_field( $c( 'country' ), $a['country'], 'option' );
update_field( $c( 'country_name' ), $a['countryName'], 'option' );
update_field( $c( 'hours' ), $hours, 'option' );
update_field( $c( 'hours_schema' ), implode( ', ', $site['hours']['schema'] ), 'option' );
update_field( $c( 'area_served' ), str_starts_with( $site['areaServed'], 'TODO' ) ? '' : $site['areaServed'], 'option' );
update_field( $c( 'social' ), array_filter( $site['social'], static fn( $k ) => ! str_starts_with( $k, '_' ), ARRAY_FILTER_USE_KEY ), 'option' );

$client_rows = [];
foreach ( $clients as $cl ) {
	$id = $upload( "$root/src/assets/img/{$cl['logo']}", $cl['name'], 'fr' );
	if ( $id ) {
		$client_rows[] = [ 'logo' => $id, 'name' => $cl['name'], 'url' => $cl['url'], 'bg' => $cl['bg'] ?? '' ];
	}
}
update_field( $c( 'clients' ), $client_rows, 'option' );
$log( 'Options: company data, ' . count( $client_rows ) . ' clients' );

/* ---------- 8. Polylang string translations ---------- */
$strings = json_decode( (string) file_get_contents( "$root/wordpress/green-comfort/inc/strings.json" ), true );
foreach ( $codes as $code ) {
	$lang = $model->get_language( $code );
	$mo   = new PLL_MO();
	$mo->import_from_db( $lang );
	foreach ( $strings as $entry ) {
		if ( isset( $entry['fr'], $entry[ $code ] ) ) {
			$mo->add_entry( $mo->make_entry( $entry['fr'], $entry[ $code ] ) );
		}
	}
	// Site tagline (WordPress registers it with Polylang automatically).
	$mo->add_entry( $mo->make_entry( $i18n['fr']['footer']['tagline'], $i18n[ $code ]['footer']['tagline'] ) );
	$mo->export_to_db( $lang );
}
$log( 'Strings: ' . count( $strings ) . ' UI strings × ' . count( $codes ) . ' languages' );

$model->clean_languages_cache();
flush_rewrite_rules( false );
WP_CLI::success( 'Import done. Open ' . home_url( '/' ) );
