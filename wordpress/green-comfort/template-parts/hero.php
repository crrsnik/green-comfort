<?php
defined( 'ABSPATH' ) || exit;
$gc_company = gc_company();
$gc_facts   = (array) gc_field( 'hero_facts', false, [] );
$gc_img     = (int) gc_field( 'hero_image' );
?>
<section class="hero" id="top" aria-labelledby="hero-title">
	<div class="container hero__grid">
		<div class="hero__content">
			<p class="eyebrow hero__eyebrow"><?php echo gc_text( gc_field( 'hero_eyebrow' ) ); ?></p>
			<h1 class="hero__title" id="hero-title"><?php echo gc_text( gc_field( 'hero_title' ) ); ?></h1>
			<p class="hero__lead"><?php echo gc_text( gc_field( 'hero_lead' ) ); ?></p>
			<div class="hero__actions">
				<a class="btn btn--accent btn--lg" href="#contact"><?php echo gc_text( gc_field( 'hero_cta' ) ); ?><?php echo gc_icon( 'arrow-right', 'btn__icon' ); ?></a>
				<?php if ( $gc_company['phone_display'] ) : ?>
				<p class="hero__call"><?php echo gc_text( gc_field( 'hero_call_prefix' ) ); ?> <a class="hero__call-link" href="tel:<?php echo esc_attr( $gc_company['phone_href'] ); ?>"><?php echo esc_html( $gc_company['phone_display'] ); ?></a></p>
				<?php endif; ?>
			</div>
			<?php if ( $gc_facts ) : ?>
			<ul class="hero__facts">
				<?php foreach ( $gc_facts as $fact ) : ?>
				<li class="hero__fact"><?php echo gc_icon( 'check', 'hero__fact-icon' ); ?><?php echo gc_text( $fact['text'] ?? '' ); ?></li>
				<?php endforeach; ?>
			</ul>
			<?php endif; ?>
		</div>
		<?php if ( $gc_img ) : ?>
		<div class="hero__media">
			<?php echo gc_picture( $gc_img, 'large', [ 'class' => 'hero__img', 'sizes' => '(min-width: 960px) 40vw, 100vw', 'loading' => 'eager', 'fetchpriority' => 'high' ] ); ?>
		</div>
		<?php endif; ?>
	</div>
</section>
