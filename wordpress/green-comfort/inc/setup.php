<?php
/**
 * Theme supports, image output, admin clean-up.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', [ 'search-form', 'gallery', 'caption', 'style', 'script' ] );
		add_theme_support( 'responsive-embeds' );
		// Keep the editor close to the site: content pages (privacy) use the theme typography.
		add_theme_support( 'editor-styles' );
	}
);

/* Uploaded JPEG/PNG get WebP sub-sizes (smaller pages, transparency kept for logos). */
add_filter(
	'image_editor_output_format',
	static function ( $formats ) {
		$formats['image/jpeg'] = 'image/webp';
		$formats['image/png']  = 'image/webp';
		return $formats;
	}
);
add_filter( 'wp_editor_set_quality', static fn( $q, $mime ) => 'image/webp' === $mime ? 72 : $q, 10, 2 );

/* The design does not use block styles or emoji scripts on the front end. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
		wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'classic-theme-styles' );
	},
	100
);
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );

/* Section anchors on the home page are plain #ids; the admin bar would cover the sticky header otherwise. */
add_action(
	'wp_head',
	static function () {
		if ( is_admin_bar_showing() ) {
			echo "<style>html{scroll-padding-top:32px}.site-header{top:32px}@media (max-width:782px){.site-header{top:46px}}</style>\n";
		}
	},
	20
);
