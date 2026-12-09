<?php
defined( 'ABSPATH' ) || exit;
status_header( 404 );
get_header();
?>
<main id="main" tabindex="-1" class="legal">
	<div class="container legal__inner">
		<header class="legal__head">
			<p class="eyebrow">404</p>
			<h1 class="legal__title"><?php echo gc_te( 'ui.notFoundTitle' ); ?></h1>
			<p class="legal__intro"><?php echo gc_te( 'ui.notFoundText' ); ?></p>
		</header>
		<p class="legal__back"><a class="btn btn--primary" href="<?php echo esc_url( gc_home_url() ); ?>"><?php echo gc_te( 'ui.back' ); ?></a></p>
	</div>
</main>
<?php
get_footer();
