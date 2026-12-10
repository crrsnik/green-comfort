<?php
/**
 * Contact form endpoint: POST /wp-json/green-comfort/v1/contact
 *
 * Same fields and behaviour as the static site (form.js posts with Accept: application/json and
 * expects 2xx on success). Each request is saved as a private `gc_request` post (so nothing is lost
 * if email delivery fails) and emailed to the company (Green Comfort → Form requests go to).
 * Email delivery on the live host: configure SMTP (e.g. the WP Mail SMTP plugin).
 */

defined( 'ABSPATH' ) || exit;

function gc_contact_action_url(): string {
	return rest_url( 'green-comfort/v1/contact' );
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'green-comfort/v1',
			'/contact',
			[
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => 'gc_contact_route',
			]
		);
	}
);

/**
 * form.js sends Accept: application/json and gets JSON. A plain browser post (JS off) is sent
 * back to the page it came from, to #contact, with ?gc_sent=1 (or 0 on a validation error).
 */
function gc_contact_route( WP_REST_Request $req ) {
	$res = gc_contact_handle( $req );
	if ( str_contains( (string) $req->get_header( 'accept' ), 'application/json' ) ) {
		return $res;
	}
	$back = wp_get_referer() ?: gc_home_url();
	$back = add_query_arg( 'gc_sent', $res->get_status() < 300 ? '1' : '0', remove_query_arg( 'gc_sent', $back ) );
	return new WP_REST_Response( null, 303, [ 'Location' => strtok( $back, '#' ) . '#contact' ] );
}

function gc_contact_handle( WP_REST_Request $req ): WP_REST_Response {
	// Single-line fields lose line breaks (they end up in mail headers: subject, Reply-To); only the message keeps them.
	$p   = static fn( $k, $max = 200 ) => mb_substr( trim( sanitize_text_field( (string) $req->get_param( $k ) ) ), 0, $max );
	$ok  = new WP_REST_Response( [ 'ok' => true ], 200 );
	$bad = static fn( $field ) => new WP_REST_Response( [ 'ok' => false, 'field' => $field ], 422 );

	// Honeypot: bots get a fake success.
	if ( '' !== $p( '_gotcha' ) ) {
		return $ok;
	}

	// Basic flood protection: 5 requests per 10 minutes per IP.
	$ip_key = 'gc_contact_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$count  = (int) get_transient( $ip_key );
	if ( $count >= 5 ) {
		return new WP_REST_Response( [ 'ok' => false, 'error' => 'rate_limited' ], 429 );
	}

	$data = [
		'name'    => $p( 'name', 120 ),
		'phone'   => $p( 'phone', 30 ),
		'email'   => sanitize_email( $p( 'email', 160 ) ),
		'method'  => $p( 'contact_method', 60 ),
		'service' => $p( 'service', 160 ),
		'message' => mb_substr( trim( sanitize_textarea_field( (string) $req->get_param( 'message' ) ) ), 0, 3000 ),
		'consent' => $p( 'consent', 10 ),
		'lang'    => sanitize_key( $p( '_language', 5 ) ),
	];

	$method_email = in_array( mb_strtolower( $data['method'] ), array_map( 'mb_strtolower', gc_contact_email_labels() ), true );
	$digits       = strlen( preg_replace( '/\D/', '', $data['phone'] ) );

	if ( '' === $data['name'] ) {
		return $bad( 'name' );
	}
	if ( '' === $data['service'] ) {
		return $bad( 'service' );
	}
	if ( $method_email ? ! is_email( $data['email'] ) : ( $digits < 8 || $digits > 15 ) ) {
		return $bad( $method_email ? 'email' : 'phone' );
	}
	if ( '' !== $data['phone'] && ( $digits < 8 || $digits > 15 ) ) {
		return $bad( 'phone' );
	}
	if ( 'yes' !== $data['consent'] ) {
		return $bad( 'consent' );
	}

	set_transient( $ip_key, $count + 1, 10 * MINUTE_IN_SECONDS );

	$post_id = wp_insert_post(
		[
			'post_type'   => 'gc_request',
			'post_status' => 'private',
			'post_title'  => $data['name'],
			'meta_input'  => [
				'_gc_phone'   => $data['phone'],
				'_gc_email'   => $data['email'],
				'_gc_method'  => $data['method'],
				'_gc_service' => $data['service'],
				'_gc_message' => $data['message'],
				'_gc_consent' => 'yes — ' . current_time( 'mysql' ),
				'_gc_lang'    => $data['lang'],
			],
		],
		true
	);

	$company = gc_company();
	$lines   = [
		'Name: ' . $data['name'],
		'Contact method: ' . $data['method'],
		'Phone: ' . ( $data['phone'] ?: '—' ),
		'Email: ' . ( $data['email'] ?: '—' ),
		'Service: ' . $data['service'],
		'Language: ' . strtoupper( $data['lang'] ),
		'',
		$data['message'] ?: '—',
	];
	if ( ! is_wp_error( $post_id ) ) {
		$lines[] = '';
		$lines[] = admin_url( 'post.php?post=' . $post_id . '&action=edit' );
	}
	$reply_name = trim( str_replace( [ '"', '<', '>', ',', ';' ], '', $data['name'] ) );
	$headers    = $data['email'] ? [ sprintf( 'Reply-To: "%s" <%s>', $reply_name, $data['email'] ) ] : [];
	$sent    = wp_mail(
		$company['recipient'],
		sprintf( '%s — %s (%s)', get_bloginfo( 'name' ), $data['name'], strtoupper( $data['lang'] ) ),
		implode( "\n", $lines ),
		$headers
	);
	if ( ! is_wp_error( $post_id ) ) {
		update_post_meta( $post_id, '_gc_mailed', $sent ? 'yes' : 'no' );
	}

	// Saved is enough for the visitor: the team sees it in Requests even if mail failed.
	return is_wp_error( $post_id ) && ! $sent ? new WP_REST_Response( [ 'ok' => false ], 500 ) : $ok;
}

/** "By email" labels in every language (the radio value is the visible label, as in the static form). */
function gc_contact_email_labels(): array {
	$entry  = gc_strings()['contact.form.methodEmail'] ?? [];
	$labels = array_values( $entry );
	$labels[] = gc_t( 'contact.form.methodEmail' );
	return array_unique( array_filter( $labels ) );
}
