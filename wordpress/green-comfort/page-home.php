<?php
/**
 * Template Name: Home
 *
 * One-page home: every section reads the fields of this page (one translation per language).
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" tabindex="-1">
	<?php
	get_template_part( 'template-parts/hero' );
	get_template_part( 'template-parts/services' );
	$gc_services = gc_services();
	foreach ( $gc_services as $gc_i => $gc_service ) {
		get_template_part( 'template-parts/service-detail', null, [ 'service' => $gc_service, 'index' => $gc_i + 1, 'count' => count( $gc_services ) ] );
	}
	get_template_part( 'template-parts/why-us' );
	get_template_part( 'template-parts/process' );
	get_template_part( 'template-parts/contact' );
	?>
</main>
<?php
get_footer();
