<?php
/**
 * Content fields (Secure Custom Fields / ACF), registered in code so they are versioned with the theme.
 *
 *   Home page (template "Home")  → hero, section headings, advantages, clients heading, steps, contact intro, SEO
 *   Service (gc_service)         → anchor, icon, summary, text, bullet points, photo gallery
 *   Options "Green Comfort"      → company data, opening hours, social links, clients
 */

defined( 'ABSPATH' ) || exit;

/** Field definition shorthand. Keys are prefixed with the group so they stay unique. */
function gc_f( string $group, string $name, string $label, string $type = 'text', array $extra = [] ): array {
	return array_merge(
		[
			'key'   => "field_gc_{$group}_{$name}",
			'name'  => $name,
			'label' => $label,
			'type'  => $type,
		],
		$extra
	);
}

function gc_tab( string $group, string $label ): array {
	return gc_f( $group, 'tab_' . sanitize_key( $label ), $label, 'tab', [ 'placement' => 'top' ] );
}

/** One text field per language (for company data that differs by language). */
function gc_per_lang_group( string $group, string $name, string $label, string $instructions = '' ): array {
	$sub = [];
	foreach ( gc_langs() as $code ) {
		$sub[] = gc_f( "{$group}_{$name}", $code, strtoupper( $code ), 'text', [ 'wrapper' => [ 'width' => 25 ] ] );
	}
	return gc_f( $group, $name, $label, 'group', [ 'layout' => 'block', 'sub_fields' => $sub, 'instructions' => $instructions ] );
}

add_action(
	'acf/init',
	static function () {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}

		/* ---------- Options page ---------- */
		acf_add_options_page(
			[
				'page_title' => 'Green Comfort — company',
				'menu_title' => 'Green Comfort',
				'menu_slug'  => 'gc-company',
				'capability' => 'manage_options',
				'icon_url'   => 'dashicons-building',
				'position'   => 2,
				'redirect'   => false,
			]
		);

		$g = 'company';
		acf_add_local_field_group(
			[
				'key'      => 'group_gc_company',
				'title'    => 'Company',
				'location' => [ [ [ 'param' => 'options_page', 'operator' => '==', 'value' => 'gc-company' ] ] ],
				'fields'   => [
					gc_tab( $g, 'Contacts' ),
					gc_f( $g, 'phone_display', 'Phone (as shown)', 'text', [ 'placeholder' => '+41 79 000 00 00', 'wrapper' => [ 'width' => 50 ] ] ),
					gc_f( $g, 'phone_href', 'Phone (for dialing)', 'text', [ 'instructions' => 'Digits with country code, e.g. +41790000000. Empty = derived from the shown number.', 'wrapper' => [ 'width' => 50 ] ] ),
					gc_f( $g, 'email', 'Email', 'email', [ 'wrapper' => [ 'width' => 50 ] ] ),
					gc_f( $g, 'form_recipient', 'Form requests go to', 'email', [ 'instructions' => 'Empty = the email above.', 'wrapper' => [ 'width' => 50 ] ] ),
					gc_f( $g, 'gtm_id', 'Google Tag Manager ID', 'text', [ 'placeholder' => 'GTM-XXXXXXX', 'instructions' => 'Empty = no analytics and no cookie banner. Analytics only runs after the visitor accepts.' ] ),
					gc_f( $g, 'street', 'Street', 'text', [ 'wrapper' => [ 'width' => 50 ] ] ),
					gc_f( $g, 'postal_code', 'Postal code', 'text', [ 'wrapper' => [ 'width' => 20 ] ] ),
					gc_f( $g, 'city', 'City', 'text', [ 'wrapper' => [ 'width' => 30 ] ] ),
					gc_f( $g, 'region', 'Region / canton code', 'text', [ 'placeholder' => 'VD', 'wrapper' => [ 'width' => 50 ] ] ),
					gc_f( $g, 'country', 'Country code', 'text', [ 'placeholder' => 'CH', 'instructions' => 'ISO 3166-1 alpha-2.', 'wrapper' => [ 'width' => 50 ] ] ),
					gc_per_lang_group( $g, 'country_name', 'Country name', 'Shown after the city.' ),
					gc_per_lang_group( $g, 'hours', 'Opening hours' ),
					gc_f( $g, 'hours_schema', 'Opening hours for search engines', 'text', [ 'placeholder' => 'Mo-Fr 08:00-18:00', 'instructions' => 'schema.org format; several ranges separated by commas.', 'wrapper' => [ 'width' => 50 ] ] ),
					gc_f( $g, 'area_served', 'Area served', 'text', [ 'wrapper' => [ 'width' => 50 ] ] ),

					gc_tab( $g, 'Social' ),
					gc_f(
						$g,
						'social',
						'Social links',
						'group',
						[
							'instructions' => 'Full URLs. Empty links are not shown. WhatsApp: https://wa.me/<digits>',
							'layout'       => 'block',
							'sub_fields'   => array_map(
								static fn( $n ) => gc_f( "{$g}_social", $n, ucfirst( $n ), 'url', [ 'wrapper' => [ 'width' => 50 ] ] ),
								[ 'facebook', 'instagram', 'linkedin', 'whatsapp' ]
							),
						]
					),

					gc_tab( $g, 'Clients' ),
					gc_f(
						$g,
						'clients',
						'Client logos',
						'repeater',
						[
							'instructions' => 'Shown in floating bubbles under “Why us”. Square logos on a transparent background work best.',
							'layout'       => 'table',
							'button_label' => 'Add client',
							'sub_fields'   => [
								gc_f( "{$g}_clients", 'logo', 'Logo', 'image', [ 'return_format' => 'id', 'preview_size' => 'thumbnail', 'required' => 1 ] ),
								gc_f( "{$g}_clients", 'name', 'Name', 'text', [ 'required' => 1 ] ),
								gc_f( "{$g}_clients", 'url', 'Website (optional)', 'url' ),
								gc_f( "{$g}_clients", 'bg', 'Bubble colour (optional)', 'color_picker', [ 'instructions' => 'Empty = white. For light logos.' ] ),
							],
						]
					),
				],
			]
		);

		/* ---------- Home page ---------- */
		$g = 'home';
		$heading = static fn( $section, $with_intro = false ) => array_filter(
			[
				gc_f( $g, "{$section}_eyebrow", 'Small label above the title', 'text', [ 'wrapper' => [ 'width' => 40 ] ] ),
				gc_f( $g, "{$section}_title", 'Title', 'text', [ 'wrapper' => [ 'width' => 60 ] ] ),
				$with_intro ? gc_f( $g, "{$section}_intro", 'Intro', 'textarea', [ 'rows' => 2, 'new_lines' => '' ] ) : null,
			]
		);

		acf_add_local_field_group(
			[
				'key'            => 'group_gc_home',
				'title'          => 'Home page sections',
				'location'       => [ [ [ 'param' => 'page_template', 'operator' => '==', 'value' => 'page-home.php' ] ] ],
				'hide_on_screen' => [ 'the_content', 'excerpt', 'discussion', 'comments', 'featured_image', 'format', 'categories', 'tags', 'send-trackbacks' ],
				'position'       => 'acf_after_title',
				'fields'         => array_merge(
					[ gc_tab( $g, 'Hero' ) ],
					[
						gc_f( $g, 'hero_eyebrow', 'Small label above the title' ),
						gc_f( $g, 'hero_title', 'Title', 'textarea', [ 'rows' => 2, 'new_lines' => '' ] ),
						gc_f( $g, 'hero_lead', 'Text', 'textarea', [ 'rows' => 3, 'new_lines' => '' ] ),
						gc_f( $g, 'hero_cta', 'Button', 'text', [ 'wrapper' => [ 'width' => 50 ] ] ),
						gc_f( $g, 'hero_call_prefix', 'Text before the phone number', 'text', [ 'placeholder' => 'or call us', 'wrapper' => [ 'width' => 50 ] ] ),
						gc_f(
							$g,
							'hero_facts',
							'Key facts (ticks under the button)',
							'repeater',
							[
								'layout'       => 'table',
								'button_label' => 'Add fact',
								'max'          => 4,
								'sub_fields'   => [ gc_f( "{$g}_facts", 'text', 'Fact' ) ],
							]
						),
						gc_f( $g, 'hero_image', 'Photo', 'image', [ 'return_format' => 'id', 'preview_size' => 'medium', 'instructions' => 'Portrait or square photo. The alt text is taken from the media library.' ] ),
					],
					[ gc_tab( $g, 'Services' ) ],
					$heading( 'services', true ),
					[ gc_f( $g, 'services_note', '', 'message', [ 'message' => 'The services themselves are edited under <a href="edit.php?post_type=gc_service">Services</a>.' ] ) ],
					[ gc_tab( $g, 'Why us' ) ],
					$heading( 'why' ),
					[
						gc_f(
							$g,
							'why_items',
							'Advantages',
							'repeater',
							[
								'layout'       => 'block',
								'button_label' => 'Add advantage',
								'sub_fields'   => [
									gc_f( "{$g}_why_item", 'icon', 'Icon', 'select', [ 'choices' => gc_icon_choices(), 'wrapper' => [ 'width' => 25 ] ] ),
									gc_f( "{$g}_why_item", 'title', 'Title', 'text', [ 'wrapper' => [ 'width' => 75 ] ] ),
									gc_f( "{$g}_why_item", 'text', 'Text', 'textarea', [ 'rows' => 2, 'new_lines' => '' ] ),
								],
							]
						),
						gc_f( $g, 'clients_eyebrow', 'Clients: label', 'text', [ 'wrapper' => [ 'width' => 40 ] ] ),
						gc_f( $g, 'clients_text', 'Clients: text', 'text', [ 'wrapper' => [ 'width' => 60 ], 'instructions' => 'Logos are managed in Green Comfort → Clients.' ] ),
					],
					[ gc_tab( $g, 'Process' ) ],
					$heading( 'process' ),
					[
						gc_f(
							$g,
							'process_steps',
							'Steps',
							'repeater',
							[
								'layout'       => 'table',
								'button_label' => 'Add step',
								'sub_fields'   => [
									gc_f( "{$g}_steps", 'title', 'Title', 'text', [ 'wrapper' => [ 'width' => 35 ] ] ),
									gc_f( "{$g}_steps", 'text', 'Text', 'textarea', [ 'rows' => 2, 'new_lines' => '' ] ),
								],
							]
						),
					],
					[ gc_tab( $g, 'Contact' ) ],
					$heading( 'contact' ),
					[
						gc_f( $g, 'contact_lead', 'Text', 'textarea', [ 'rows' => 2, 'new_lines' => '' ] ),
						gc_f( $g, 'contact_free_note', 'Highlighted note', 'text', [ 'placeholder' => 'The first consultation is free.' ] ),
					],
					[ gc_tab( $g, 'SEO' ) ],
					[
						gc_f( $g, 'seo_title', 'Browser / search title', 'text' ),
						gc_f( $g, 'seo_description', 'Search description', 'textarea', [ 'rows' => 3, 'new_lines' => '', 'instructions' => 'About 150 characters.' ] ),
					]
				),
			]
		);

		/* ---------- Service ---------- */
		$g = 'service';
		acf_add_local_field_group(
			[
				'key'      => 'group_gc_service',
				'title'    => 'Service',
				'location' => [ [ [ 'param' => 'post_type', 'operator' => '==', 'value' => 'gc_service' ] ] ],
				'position' => 'acf_after_title',
				'fields'   => [
					gc_f( $g, 'anchor', 'Anchor', 'text', [ 'required' => 1, 'instructions' => 'Latin letters, same in every language (e.g. heating). Used in links like /#heating.', 'wrapper' => [ 'width' => 50 ] ] ),
					gc_f( $g, 'icon', 'Icon', 'select', [ 'choices' => gc_icon_choices(), 'wrapper' => [ 'width' => 50 ] ] ),
					gc_f( $g, 'short', 'Card text', 'textarea', [ 'rows' => 2, 'new_lines' => '', 'instructions' => 'One sentence for the service card.' ] ),
					gc_f( $g, 'body', 'Description', 'textarea', [ 'rows' => 8, 'new_lines' => '', 'instructions' => 'Separate paragraphs with an empty line.' ] ),
					gc_f(
						$g,
						'bullets',
						'Bullet points',
						'repeater',
						[
							'layout'       => 'table',
							'button_label' => 'Add point',
							'sub_fields'   => [ gc_f( "{$g}_bullets", 'text', 'Point' ) ],
						]
					),
					gc_f( $g, 'gallery', 'Photos', 'gallery', [ 'return_format' => 'id', 'preview_size' => 'medium', 'insert' => 'append', 'instructions' => 'Carousel next to the text. Alt text comes from the media library (per language).' ] ),
				],
			]
		);
	}
);
