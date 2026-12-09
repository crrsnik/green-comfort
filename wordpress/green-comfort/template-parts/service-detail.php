<?php
/**
 * One service. Args: service (WP_Post), index (1-based), count.
 */
defined( 'ABSPATH' ) || exit;
$gc_s       = $args['service'];
$gc_index   = (int) $args['index'];
$gc_anchor  = gc_service_anchor( $gc_s );
$gc_bullets = (array) gc_field( 'bullets', $gc_s->ID, [] );
?>
<section class="section service-detail<?php echo 0 === $gc_index % 2 ? ' service-detail--reverse' : ''; ?>" id="<?php echo esc_attr( $gc_anchor ); ?>" aria-labelledby="<?php echo esc_attr( $gc_anchor ); ?>-title">
	<div class="container service-detail__grid">
		<div class="service-detail__content">
			<p class="service-detail__index"><span class="service-detail__icon"><?php echo gc_icon( (string) gc_field( 'icon', $gc_s->ID, 'check' ) ); ?></span><span aria-hidden="true"><?php echo esc_html( gc_pad2( $gc_index ) . ' / ' . gc_pad2( (int) $args['count'] ) ); ?></span></p>
			<h2 class="service-detail__title" id="<?php echo esc_attr( $gc_anchor ); ?>-title"><?php echo gc_text( get_the_title( $gc_s ) ); ?></h2>
			<?php foreach ( gc_paragraphs( gc_field( 'body', $gc_s->ID ) ) as $para ) : ?>
			<p class="service-detail__text"><?php echo gc_text( $para ); ?></p>
			<?php endforeach; ?>
			<?php if ( $gc_bullets ) : ?>
			<ul class="service-detail__bullets">
				<?php foreach ( $gc_bullets as $b ) : ?>
				<li class="service-detail__bullet"><?php echo gc_icon( 'check', 'service-detail__bullet-icon' ); ?><?php echo gc_text( $b['text'] ?? '' ); ?></li>
				<?php endforeach; ?>
			</ul>
			<?php endif; ?>
			<a class="link-arrow" href="#contact" data-prefill-service="<?php echo esc_attr( $gc_anchor ); ?>"><?php echo gc_te( 'ui.serviceCta' ); ?><?php echo gc_icon( 'arrow-right', 'link-arrow__icon' ); ?></a>
		</div>
		<div class="service-detail__media">
			<?php get_template_part( 'template-parts/carousel', null, [ 'service' => $gc_s, 'anchor' => $gc_anchor ] ); ?>
		</div>
	</div>
</section>
