<?php
/**
 * UI strings (navigation, form labels and errors, aria labels, footer).
 *
 * Defaults for every language come from inc/strings.json (generated from src/_data/i18n by `npm run wp:build`).
 * The French text is registered with Polylang, so any string can be edited in
 * Languages → Translations (group "Green Comfort"); an edited translation wins over the default.
 */

defined( 'ABSPATH' ) || exit;

function gc_strings(): array {
	static $strings = null;
	if ( null === $strings ) {
		$file    = GC_DIR . '/inc/strings.json';
		$strings = is_readable( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : [];
	}
	return $strings;
}

/** Translated UI string by key, e.g. gc_t( 'contact.form.submit' ). */
function gc_t( string $key ): string {
	$entry = gc_strings()[ $key ] ?? null;
	if ( ! $entry ) {
		return $key;
	}
	$lang     = gc_lang();
	$original = $entry['fr'] ?? reset( $entry );
	if ( function_exists( 'pll__' ) ) {
		$translated = pll__( $original );
		if ( $translated !== $original || 'fr' === $lang ) {
			return $translated;
		}
	}
	return $entry[ $lang ] ?? $original;
}

/** Escaped UI string. */
function gc_te( string $key ): string {
	return esc_html( gc_typo( gc_t( $key ) ) );
}

add_action(
	'init',
	static function () {
		if ( ! is_admin() || ! function_exists( 'pll_register_string' ) ) {
			return;
		}
		foreach ( gc_strings() as $key => $entry ) {
			$original = $entry['fr'] ?? reset( $entry );
			pll_register_string( $key, $original, 'Green Comfort', strlen( $original ) > 60 );
		}
	}
);
