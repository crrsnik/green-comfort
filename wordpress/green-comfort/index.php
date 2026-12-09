<?php
/**
 * Fallback template (blog index, archives). The site has no blog; this keeps any listing readable.
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" tabindex="-1" class="legal">
	<div class="container legal__inner">
		<header class="legal__head"><h1 class="legal__title"><?php echo esc_html( wp_get_document_title() ); ?></h1></header>
		<div class="legal__body">
			<?php while ( have_posts() ) : the_post(); ?>
			<section class="legal__section">
				<h2 class="legal__h2"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<?php the_excerpt(); ?>
			</section>
			<?php endwhile; ?>
		</div>
	</div>
</main>
<?php
get_footer();
