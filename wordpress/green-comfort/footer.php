<?php
/**
 * Site footer + wp_footer. (Static source: src/_includes/sections/footer.njk)
 */
defined( 'ABSPATH' ) || exit;
$gc_company = gc_company();
$gc_base    = gc_nav_base();
$gc_social  = array_filter( array_intersect_key( $gc_company['social'], array_flip( [ 'facebook', 'instagram', 'linkedin', 'whatsapp' ] ) ) );
?>
<footer class="site-footer">
	<div class="container site-footer__grid">
		<div class="site-footer__brand">
			<a class="site-footer__logo" href="<?php echo esc_url( gc_home_url() ); ?>" aria-label="<?php echo esc_attr( gc_t( 'ui.home' ) ); ?>"><?php gc_inline_svg( 'logo-compact-tagline.svg' ); ?></a>
			<p class="site-footer__tagline"><?php echo gc_te( 'footer.tagline' ); ?></p>
		</div>

		<nav class="site-footer__col" aria-labelledby="footer-services">
			<h2 class="site-footer__heading" id="footer-services"><?php echo gc_te( 'footer.servicesTitle' ); ?></h2>
			<ul class="site-footer__list">
				<?php foreach ( gc_services() as $s ) : ?>
				<li><a class="site-footer__link" href="<?php echo esc_attr( $gc_base . '#' . gc_service_anchor( $s ) ); ?>"><?php echo esc_html( get_the_title( $s ) ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<div class="site-footer__col">
			<h2 class="site-footer__heading"><?php echo gc_te( 'footer.contactTitle' ); ?></h2>
			<ul class="site-footer__list">
				<?php if ( $gc_company['phone_display'] ) : ?>
				<li><a class="site-footer__link" href="tel:<?php echo esc_attr( $gc_company['phone_href'] ); ?>"><?php echo gc_icon( 'phone', 'site-footer__icon' ); ?><?php echo esc_html( $gc_company['phone_display'] ); ?></a></li>
				<?php endif; ?>
				<?php if ( $gc_company['email'] ) : ?>
				<li><a class="site-footer__link" href="mailto:<?php echo esc_attr( $gc_company['email'] ); ?>"><?php echo gc_icon( 'mail', 'site-footer__icon' ); ?><?php echo esc_html( $gc_company['email'] ); ?></a></li>
				<?php endif; ?>
				<?php if ( $gc_company['address'] ) : ?>
				<li class="site-footer__text"><?php echo gc_icon( 'pin', 'site-footer__icon' ); ?><span><?php echo esc_html( $gc_company['address'] ); ?></span></li>
				<?php endif; ?>
				<?php if ( $gc_company['hours'] ) : ?>
				<li class="site-footer__text"><?php echo gc_icon( 'clock', 'site-footer__icon' ); ?><span><?php echo esc_html( $gc_company['hours'] ); ?></span></li>
				<?php endif; ?>
			</ul>
			<?php if ( $gc_social ) : ?>
			<ul class="site-footer__social" aria-label="<?php echo esc_attr( gc_t( 'footer.social' ) ); ?>">
				<?php foreach ( $gc_social as $net => $url ) : ?>
				<li><a class="icon-btn site-footer__social-link" href="<?php echo esc_url( $url ); ?>" rel="noopener" target="_blank" aria-label="<?php echo esc_attr( ucfirst( $net ) ); ?>"><?php echo gc_icon( $net ); ?></a></li>
				<?php endforeach; ?>
			</ul>
			<?php endif; ?>
		</div>

		<div class="site-footer__col">
			<h2 class="site-footer__heading"><?php echo gc_te( 'footer.languageTitle' ); ?></h2>
			<?php get_template_part( 'template-parts/lang-switcher', null, [ 'mod' => 'footer' ] ); ?>
		</div>
	</div>
	<div class="site-footer__bar">
		<div class="container site-footer__bottom">
			<p>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( $gc_company['name'] ); ?>. <?php echo gc_te( 'footer.rights' ); ?></p>
			<a class="site-footer__link" href="<?php echo esc_url( gc_privacy_url() ); ?>"<?php echo is_page() && get_permalink() === gc_privacy_url() ? ' aria-current="page"' : ''; ?>><?php echo gc_te( 'footer.privacy' ); ?></a>
			<?php if ( $gc_company['gtm'] ) : ?>
			<button class="site-footer__link" type="button" data-consent-open hidden><?php echo gc_te( 'footer.cookies' ); ?></button>
			<?php endif; ?>
		</div>
	</div>
</footer>
<?php if ( $gc_company['gtm'] ) : ?>
<section class="consent" data-consent hidden aria-label="<?php echo esc_attr( gc_t( 'ui.consent.label' ) ); ?>">
	<p class="consent__text"><?php echo gc_text( gc_t( 'ui.consent.text' ) ); ?> <a href="<?php echo esc_url( gc_privacy_url() ); ?>#data"><?php echo gc_te( 'ui.consent.more' ); ?></a></p>
	<div class="consent__actions">
		<button class="btn btn--sm consent__btn--ghost" type="button" data-consent-choice="denied"><?php echo gc_te( 'ui.consent.refuse' ); ?></button>
		<button class="btn btn--sm" type="button" data-consent-choice="granted"><?php echo gc_te( 'ui.consent.accept' ); ?></button>
	</div>
</section>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
