<?php
/**
 * Template helpers (PHP versions of the Nunjucks macros and filters).
 */

defined( 'ABSPATH' ) || exit;

/** Fallback language list when Polylang is not active. */
const GC_LANGS = [ 'fr', 'en', 'ru', 'pt' ];

/** Current language slug (fr, en, ru, pt). */
function gc_lang(): string {
	if ( function_exists( 'pll_current_language' ) && pll_current_language( 'slug' ) ) {
		return pll_current_language( 'slug' );
	}
	return substr( get_locale(), 0, 2 );
}

/** All language slugs, default language first. */
function gc_langs(): array {
	if ( function_exists( 'pll_languages_list' ) ) {
		$list = pll_languages_list( [ 'fields' => 'slug' ] );
		if ( $list ) {
			return $list;
		}
	}
	return GC_LANGS;
}

/** Home URL in the current language. */
function gc_home_url(): string {
	return function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
}

/** Prefix for section anchors: "" on the home page (same-page links), the home URL elsewhere. */
function gc_nav_base(): string {
	return is_front_page() ? '' : gc_home_url();
}

/** Privacy policy URL in the current language. */
function gc_privacy_url(): string {
	$id = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( $id && function_exists( 'pll_get_post' ) ) {
		$id = pll_get_post( $id ) ?: $id;
	}
	return $id ? get_permalink( $id ) : '#';
}

/** <svg><use> icon from the inline sprite. */
function gc_icon( string $name, string $class = '' ): string {
	return sprintf(
		'<svg class="icon%s" aria-hidden="true" focusable="false"><use href="#i-%s"></use></svg>',
		$class ? ' ' . esc_attr( $class ) : '',
		esc_attr( $name )
	);
}

/** Icons available for advantages and services (select field choices). */
function gc_icon_choices(): array {
	return [
		'heat-pump'   => 'Heat pump',
		'plumbing'    => 'Plumbing',
		'ventilation' => 'Ventilation',
		'visit'       => 'Visit',
		'price'       => 'Price',
		'shield'      => 'Shield',
		'expertise'   => 'Expertise',
		'clean'       => 'Clean',
		'check'       => 'Check',
		'clock'       => 'Clock',
		'phone'       => 'Phone',
	];
}

/** Print an inline SVG from assets/inline (icon sprite, logo lockups). */
function gc_inline_svg( string $file ): void {
	$path = GC_DIR . '/assets/inline/' . basename( $file );
	if ( is_readable( $path ) ) {
		echo file_get_contents( $path ); // phpcs:ignore WordPress.Security.EscapeOutput -- trusted theme file
	}
}

/**
 * Typography: non-breaking spaces per language (same rules as the static site).
 * RU: after 1–2-letter words, before em dashes, between number and %.
 * FR: narrow NBSP before ; : ! ? % » and after «.
 * PT: NBSP between number and % / €, before em dashes.
 */
function gc_typo( ?string $str, ?string $lang = null ): string {
	if ( null === $str || '' === $str ) {
		return '';
	}
	$lang  = $lang ?? gc_lang();
	$nbsp  = "\u{00A0}";
	$nnbsp = "\u{202F}";
	$s     = $str;
	if ( 'ru' === $lang ) {
		for ( $i = 0; $i < 2; $i++ ) { // second pass for chains: «и в доме»
			$s = preg_replace( '/(^|[\s(«])([А-Яа-яЁё]{1,2})\s+/u', '$1$2' . $nbsp, $s );
		}
		$s = preg_replace( '/\s+—/u', $nbsp . '—', $s );
		$s = preg_replace( '/(\d)\s+%/u', '$1' . $nbsp . '%', $s );
	} elseif ( 'fr' === $lang ) {
		$s = preg_replace( '/\s+([;:!?%»])/u', $nnbsp . '$1', $s );
		$s = preg_replace( '/«\s+/u', '«' . $nnbsp, $s );
		$s = preg_replace( '/(\d)\s+(h|€)/u', '$1' . $nbsp . '$2', $s );
		$s = preg_replace( '/\s+—/u', $nbsp . '—', $s );
	} elseif ( 'pt' === $lang ) {
		$s = preg_replace( '/(\d)\s+(%|€)/u', '$1' . $nbsp . '$2', $s );
		$s = preg_replace( '/\s+—/u', $nbsp . '—', $s );
	}
	return $s;
}

/** Escaped + typographed text. */
function gc_text( ?string $str ): string {
	return esc_html( gc_typo( $str ) );
}

/** "Photo {n} of {total}" interpolation. */
function gc_fmt( string $str, array $vars ): string {
	return preg_replace_callback(
		'/\{(\w+)\}/',
		static fn( $m ) => array_key_exists( $m[1], $vars ) ? (string) $vars[ $m[1] ] : $m[0],
		$str
	);
}

function gc_pad2( int $n ): string {
	return str_pad( (string) $n, 2, '0', STR_PAD_LEFT );
}

/** SCF/ACF field with a fallback when the plugin is inactive or the field is empty. */
function gc_field( string $name, $post_id = false, $default = '' ) {
	if ( ! function_exists( 'get_field' ) ) {
		return $default;
	}
	$value = get_field( $name, $post_id );
	return ( null === $value || '' === $value || false === $value ) ? $default : $value;
}

/** Split a textarea into paragraphs (blank line = new paragraph). */
function gc_paragraphs( ?string $text ): array {
	if ( ! $text ) {
		return [];
	}
	return array_values( array_filter( array_map( 'trim', preg_split( "/\R\s*\R/u", $text ) ) ) );
}

/**
 * Company data from the options page, with per-language values resolved.
 * Keys: name, phone_display, phone_href, email, recipient, street, postal_code, city, region,
 *       country, country_name, address, hours, hours_schema[], area_served, social[]
 */
function gc_company(): array {
	static $cache = [];
	$lang = gc_lang();
	if ( isset( $cache[ $lang ] ) ) {
		return $cache[ $lang ];
	}
	$opt = static fn( $k, $d = '' ) => gc_field( $k, 'option', $d );
	$per_lang = static function ( $k ) use ( $opt, $lang ) {
		$v = $opt( $k, [] );
		return is_array( $v ) ? ( $v[ $lang ] ?? ( $v['fr'] ?? '' ) ) : (string) $v;
	};

	$c = [
		'name'          => get_bloginfo( 'name' ) ?: 'Green Comfort',
		'phone_display' => $opt( 'phone_display' ),
		'phone_href'    => $opt( 'phone_href' ),
		'email'         => $opt( 'email', get_option( 'admin_email' ) ),
		'street'        => $opt( 'street' ),
		'postal_code'   => $opt( 'postal_code' ),
		'city'          => $opt( 'city' ),
		'region'        => $opt( 'region' ),
		'country'       => $opt( 'country' ),
		'country_name'  => $per_lang( 'country_name' ),
		'hours'         => $per_lang( 'hours' ),
		'hours_schema'  => array_values( array_filter( array_map( 'trim', explode( ',', (string) $opt( 'hours_schema' ) ) ) ) ),
		'area_served'   => $opt( 'area_served' ),
		'social'        => array_filter( (array) $opt( 'social', [] ) ),
		'gtm'           => preg_match( '/^GTM-[A-Z0-9]+$/', (string) $opt( 'gtm_id' ) ) ? (string) $opt( 'gtm_id' ) : '',
	];
	$c['recipient'] = $opt( 'form_recipient', $c['email'] );
	if ( ! $c['phone_href'] && $c['phone_display'] ) {
		$c['phone_href'] = preg_replace( '/[^\d+]/', '', $c['phone_display'] );
	}
	$c['address'] = implode(
		', ',
		array_filter( [ $c['street'], trim( $c['postal_code'] . ' ' . $c['city'] ), $c['country_name'] ] )
	);
	return $cache[ $lang ] = $c;
}

/** Services in the current language, in menu order. */
function gc_services(): array {
	static $cache = [];
	$lang = gc_lang();
	if ( ! isset( $cache[ $lang ] ) ) {
		$args = [
			'post_type'      => 'gc_service',
			'posts_per_page' => -1,
			'orderby'        => [ 'menu_order' => 'ASC', 'ID' => 'ASC' ],
			'no_found_rows'  => true,
		];
		if ( function_exists( 'pll_current_language' ) ) {
			$args['lang'] = $lang;
		}
		$cache[ $lang ] = get_posts( $args );
	}
	return $cache[ $lang ];
}

/** Anchor id for a service (same across languages so the language switch keeps the position). */
function gc_service_anchor( WP_Post $service ): string {
	return sanitize_title( gc_field( 'anchor', $service->ID, $service->post_name ) );
}

/** Image wrapped in <picture> (the CSS targets the wrapper, as in the static site). */
function gc_picture( int $id, string $size, array $attr = [] ): string {
	if ( ! $id ) {
		return '';
	}
	return '<picture>' . wp_get_attachment_image( $id, $size, false, $attr ) . '</picture>';
}

/** Home page of the current language (the page that holds the section fields). */
function gc_home_id(): int {
	$id = (int) get_option( 'page_on_front' );
	if ( $id && function_exists( 'pll_get_post' ) ) {
		$id = pll_get_post( $id ) ?: $id;
	}
	return $id;
}

/**
 * Languages for the switchers: [ code, label, name, url, current ].
 * On a page without a translation Polylang links to that language's home page.
 */
function gc_languages(): array {
	if ( ! function_exists( 'pll_the_languages' ) ) {
		return [ [ 'code' => gc_lang(), 'label' => strtoupper( gc_lang() ), 'name' => strtoupper( gc_lang() ), 'url' => home_url( '/' ), 'current' => true ] ];
	}
	$raw = pll_the_languages( [ 'raw' => 1, 'hide_if_empty' => 0, 'hide_if_no_translation' => 0 ] );
	return array_values(
		array_map(
			static fn( $l ) => [
				'code'    => $l['slug'],
				'label'   => strtoupper( $l['slug'] ),
				'name'    => $l['name'],
				'url'     => $l['url'],
				'current' => ! empty( $l['current_lang'] ),
			],
			(array) $raw
		)
	);
}

function gc_current_language_name(): string {
	foreach ( gc_languages() as $l ) {
		if ( $l['current'] ) {
			return $l['name'];
		}
	}
	return strtoupper( gc_lang() );
}
