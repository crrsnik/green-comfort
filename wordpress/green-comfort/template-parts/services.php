<?php
defined( 'ABSPATH' ) || exit;
$gc_services = gc_services();
?>
<section class="section services" id="services" aria-labelledby="services-title">
	<div class="container">
		<header class="section-head">
			<p class="eyebrow"><?php echo gc_text( gc_field( 'services_eyebrow' ) ); ?></p>
			<h2 class="section-head__title" id="services-title"><?php echo gc_text( gc_field( 'services_title' ) ); ?></h2>
			<?php if ( gc_field( 'services_intro' ) ) : ?>
			<p class="section-head__lead"><?php echo gc_text( gc_field( 'services_intro' ) ); ?></p>
			<?php endif; ?>
		</header>
		<ul class="services__grid">
			<?php foreach ( $gc_services as $i => $s ) : ?>
			<li class="services__item">
				<a class="service-card" href="#<?php echo esc_attr( gc_service_anchor( $s ) ); ?>">
					<span class="service-card__top">
						<span class="service-card__icon"><?php echo gc_icon( (string) gc_field( 'icon', $s->ID, 'check' ) ); ?></span>
						<span class="service-card__num" aria-hidden="true"><?php echo esc_html( gc_pad2( $i + 1 ) ); ?></span>
					</span>
					<h3 class="service-card__title"><?php echo gc_text( get_the_title( $s ) ); ?></h3>
					<p class="service-card__text"><?php echo gc_text( gc_field( 'short', $s->ID ) ); ?></p>
					<span class="service-card__more"><?php echo gc_te( 'services.more' ); ?><?php echo gc_icon( 'arrow-down', 'service-card__arrow' ); ?></span>
				</a>
			</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
