<?php
/**
 * Photo carousel from the service gallery. Works without JS (scroll-snap); carousel.js adds arrows, dots, keys.
 * Args: service (WP_Post), anchor.
 */
defined( 'ABSPATH' ) || exit;
$gc_ids = array_map( 'intval', (array) gc_field( 'gallery', $args['service']->ID, [] ) );
if ( ! $gc_ids ) {
	return;
}
$gc_total = count( $gc_ids );
$gc_vp    = 'carousel-' . $args['anchor'];
?>
<div class="carousel" data-carousel role="region" aria-roledescription="carousel"
	aria-label="<?php echo esc_attr( gc_fmt( gc_t( 'ui.carousel.label' ), [ 'title' => get_the_title( $args['service'] ) ] ) ); ?>">
	<div class="carousel__viewport" id="<?php echo esc_attr( $gc_vp ); ?>" data-carousel-viewport tabindex="0">
		<div class="carousel__track">
			<?php foreach ( $gc_ids as $i => $id ) : ?>
			<div class="carousel__slide" data-carousel-slide role="group" aria-roledescription="slide"
				aria-label="<?php echo esc_attr( gc_fmt( gc_t( 'ui.carousel.slide' ), [ 'n' => $i + 1, 'total' => $gc_total ] ) ); ?>">
				<?php echo gc_picture( $id, 'large', [ 'class' => 'carousel__img', 'sizes' => '(min-width: 1280px) 600px, (min-width: 960px) 48vw, calc(100vw - 2rem)', 'loading' => 'lazy' ] ); ?>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
	<div class="carousel__controls">
		<button class="carousel__btn" type="button" data-carousel-prev aria-controls="<?php echo esc_attr( $gc_vp ); ?>" aria-label="<?php echo esc_attr( gc_t( 'ui.carousel.prev' ) ); ?>"><?php echo gc_icon( 'chevron-left' ); ?></button>
		<div class="carousel__dots" role="group" aria-label="<?php echo esc_attr( gc_t( 'ui.carousel.dots' ) ); ?>">
			<?php for ( $i = 0; $i < $gc_total; $i++ ) : ?>
			<button class="carousel__dot" type="button" data-carousel-dot="<?php echo (int) $i; ?>" aria-controls="<?php echo esc_attr( $gc_vp ); ?>"
				aria-label="<?php echo esc_attr( gc_fmt( gc_t( 'ui.carousel.dot' ), [ 'n' => $i + 1 ] ) ); ?>"<?php echo 0 === $i ? ' aria-current="true"' : ''; ?>></button>
			<?php endfor; ?>
		</div>
		<p class="carousel__counter" aria-hidden="true"><span data-carousel-current>01</span> / <?php echo esc_html( gc_pad2( $gc_total ) ); ?></p>
		<button class="carousel__btn" type="button" data-carousel-next aria-controls="<?php echo esc_attr( $gc_vp ); ?>" aria-label="<?php echo esc_attr( gc_t( 'ui.carousel.next' ) ); ?>"><?php echo gc_icon( 'chevron-right' ); ?></button>
	</div>
	<p class="visually-hidden" aria-live="polite" data-carousel-status></p>
</div>
