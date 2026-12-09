<?php
/**
 * Title, description, Open Graph, schema.org. (WordPress core prints canonical; Polylang prints hreflang.)
 * If an SEO plugin (Yoast, Rank Math, SEOPress) is installed, this file steps aside.
 */

defined( 'ABSPATH' ) || exit;

function gc_seo_plugin_active(): bool {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/** Description for the current page. */
function gc_meta_description(): string {
	if ( is_page_template( 'page-home.php' ) ) {
		return (string) gc_field( 'seo_description', get_queried_object_id() );
	}
	if ( is_singular() ) {
		$post = get_queried_object();
		$text = has_excerpt( $post ) ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
		return wp_trim_words( $text, 28, '…' );
	}
	return get_bloginfo( 'description' );
}

add_filter(
	'pre_get_document_title',
	static function ( $title ) {
		if ( gc_seo_plugin_active() ) {
			return $title;
		}
		if ( is_page_template( 'page-home.php' ) ) {
			$custom = gc_field( 'seo_title', get_queried_object_id() );
			return $custom ? gc_typo( $custom ) : $title;
		}
		return $title;
	}
);
add_filter( 'document_title_separator', static fn() => '—' );

add_action(
	'wp_head',
	static function () {
		if ( gc_seo_plugin_active() ) {
			return;
		}
		$desc  = gc_typo( gc_meta_description() );
		$title = wp_get_document_title();
		$url   = is_front_page() ? gc_home_url() : ( is_singular() ? get_permalink() : home_url( add_query_arg( [] ) ) );
		$img   = GC_URI . '/assets/brand/og-image.jpg';
		if ( is_singular() && has_post_thumbnail() ) {
			$img = get_the_post_thumbnail_url( null, 'large' );
		}
		$locale = function_exists( 'pll_current_language' ) ? pll_current_language( 'locale' ) : get_locale();

		if ( $desc ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		}
		$og = [
			'og:type'        => 'website',
			'og:site_name'   => get_bloginfo( 'name' ),
			'og:title'       => $title,
			'og:description' => $desc,
			'og:url'         => $url,
			'og:image'       => $img,
			'og:locale'      => $locale,
		];
		foreach ( array_filter( $og ) as $prop => $content ) {
			printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $prop ), esc_attr( $content ) );
		}
		if ( function_exists( 'pll_languages_list' ) ) {
			foreach ( pll_languages_list( [ 'fields' => 'locale' ] ) as $alt ) {
				if ( $alt !== $locale ) {
					printf( '<meta property="og:locale:alternate" content="%s">' . "\n", esc_attr( $alt ) );
				}
			}
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";

		if ( is_page_template( 'page-home.php' ) ) {
			echo '<script type="application/ld+json">' . wp_json_encode( gc_schema(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
		}
	},
	2
);

/** schema.org HVACBusiness for the home page. */
function gc_schema(): array {
	$c       = gc_company();
	$home    = home_url( '/' );
	$page_id = get_queried_object_id();
	$social  = array_values( array_filter( $c['social'] ) );
	$data    = [
		'@context'    => 'https://schema.org',
		'@type'       => 'HVACBusiness',
		'@id'         => $home . '#business',
		'name'        => $c['name'],
		'url'         => gc_home_url(),
		'description' => (string) gc_field( 'seo_description', $page_id ),
		'inLanguage'  => gc_lang(),
		'telephone'   => $c['phone_href'],
		'email'       => $c['email'],
		'image'       => GC_URI . '/assets/brand/og-image.jpg',
		'logo'        => GC_URI . '/assets/brand/logo.svg',
		'address'     => array_filter(
			[
				'@type'           => 'PostalAddress',
				'streetAddress'   => $c['street'],
				'postalCode'      => $c['postal_code'],
				'addressLocality' => $c['city'],
				'addressRegion'   => $c['region'],
				'addressCountry'  => $c['country'],
			]
		),
		'openingHours' => $c['hours_schema'],
		'areaServed'   => $c['area_served'],
	];
	if ( $social ) {
		$data['sameAs'] = $social;
	}
	$services = gc_services();
	if ( $services ) {
		$data['hasOfferCatalog'] = [
			'@type'           => 'OfferCatalog',
			'name'            => (string) gc_field( 'services_title', $page_id ),
			'itemListElement' => array_map(
				static fn( $s ) => [
					'@type'       => 'Offer',
					'itemOffered' => [
						'@type'       => 'Service',
						'name'        => get_the_title( $s ),
						'description' => (string) gc_field( 'short', $s->ID ),
					],
				],
				$services
			),
		];
	}
	return array_filter( $data, static fn( $v ) => '' !== $v && [] !== $v );
}
