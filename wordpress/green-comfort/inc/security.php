<?php
/**
 * Hardening that a brochure site can afford without plugins:
 * security headers, no user enumeration, no XML-RPC, no version strings.
 */

defined( 'ABSPATH' ) || exit;

/* Security headers on every front-end response (the host may add HSTS; see README). */
add_action(
	'send_headers',
	static function () {
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()' );
		header_remove( 'X-Powered-By' );
	}
);

/* Author archives (/?author=1 → /author/admin/) reveal login names; the site has no use for them. */
add_action(
	'template_redirect',
	static function () {
		if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( gc_home_url(), 301 );
			exit;
		}
	},
	1
);

/* REST users list only for logged-in editors. */
add_filter(
	'rest_endpoints',
	static function ( $endpoints ) {
		if ( ! current_user_can( 'list_users' ) ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
);

/* oEmbed responses carry the author name and URL. */
add_filter(
	'oembed_response_data',
	static function ( $data ) {
		unset( $data['author_name'], $data['author_url'] );
		return $data;
	}
);

/* XML-RPC: not used (no mobile app / Jetpack); a common brute-force target. */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'wp_headers', static fn( $h ) => array_diff_key( $h, [ 'X-Pingback' => 1 ] ) );
remove_action( 'wp_head', 'rsd_link' );

/* Do not advertise the WordPress version. */
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

/* Login errors should not tell whether the username exists. */
add_filter( 'login_errors', static fn() => __( '<strong>Error:</strong> The username or password is incorrect.' ) );
