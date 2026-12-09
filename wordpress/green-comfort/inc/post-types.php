<?php
/**
 * Post types: services (translated, shown on the home page) and contact requests (admin only).
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		register_post_type(
			'gc_service',
			[
				'labels'       => [
					'name'          => 'Services',
					'singular_name' => 'Service',
					'add_new_item'  => 'Add service',
					'edit_item'     => 'Edit service',
					'menu_name'     => 'Services',
				],
				'description'  => 'Services shown on the home page, in menu order.',
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => false, // classic editor screen: title + fields only
				'menu_icon'    => 'dashicons-hammer',
				'menu_position' => 21,
				'supports'     => [ 'title', 'page-attributes' ],
				'hierarchical' => false,
			]
		);

		register_post_type(
			'gc_request',
			[
				'labels'          => [
					'name'          => 'Requests',
					'singular_name' => 'Request',
					'menu_name'     => 'Requests',
					'edit_item'     => 'Request',
				],
				'description'     => 'Contact form submissions.',
				'public'          => false,
				'show_ui'         => true,
				'show_in_rest'    => false,
				'menu_icon'       => 'dashicons-email-alt',
				'menu_position'   => 22,
				'supports'        => [ 'title' ],
				'capability_type' => 'post',
				'capabilities'    => [ 'create_posts' => 'do_not_allow' ],
				'map_meta_cap'    => true,
			]
		);
	}
);

/* Services are translated with Polylang; requests are not. */
add_filter(
	'pll_get_post_types',
	static function ( $types, $is_settings ) {
		$types['gc_service'] = 'gc_service';
		unset( $types['gc_request'] );
		return $types;
	},
	10,
	2
);

/* Requests list: show contact details in columns, details in a read-only box. */
add_filter(
	'manage_gc_request_posts_columns',
	static fn( $cols ) => [
		'cb'         => $cols['cb'],
		'title'      => 'Name',
		'gc_contact' => 'Contact',
		'gc_service' => 'Service',
		'gc_lang'    => 'Language',
		'date'       => $cols['date'],
	]
);
add_action(
	'manage_gc_request_posts_custom_column',
	static function ( $col, $post_id ) {
		$m = static fn( $k ) => esc_html( (string) get_post_meta( $post_id, $k, true ) );
		if ( 'gc_contact' === $col ) {
			echo $m( '_gc_phone' ) . '<br>' . $m( '_gc_email' ) . '<br><em>' . $m( '_gc_method' ) . '</em>';
		} elseif ( 'gc_service' === $col ) {
			echo $m( '_gc_service' );
		} elseif ( 'gc_lang' === $col ) {
			echo strtoupper( $m( '_gc_lang' ) );
		}
	},
	10,
	2
);
add_action(
	'add_meta_boxes_gc_request',
	static function () {
		add_meta_box(
			'gc_request_details',
			'Request',
			static function ( $post ) {
				$rows = [
					'Name'           => $post->post_title,
					'Phone'          => get_post_meta( $post->ID, '_gc_phone', true ),
					'Email'          => get_post_meta( $post->ID, '_gc_email', true ),
					'Contact method' => get_post_meta( $post->ID, '_gc_method', true ),
					'Service'        => get_post_meta( $post->ID, '_gc_service', true ),
					'Language'       => strtoupper( (string) get_post_meta( $post->ID, '_gc_lang', true ) ),
					'Message'        => get_post_meta( $post->ID, '_gc_message', true ),
					'Consent'        => get_post_meta( $post->ID, '_gc_consent', true ),
				];
				echo '<table class="widefat striped"><tbody>';
				foreach ( $rows as $label => $value ) {
					printf( '<tr><th style="width:10rem">%s</th><td>%s</td></tr>', esc_html( $label ), nl2br( esc_html( (string) $value ) ) );
				}
				echo '</tbody></table>';
			},
			'gc_request',
			'normal',
			'high'
		);
	}
);
