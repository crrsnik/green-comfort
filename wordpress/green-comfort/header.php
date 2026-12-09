<?php
/**
 * Document head + site header. (Static source: src/_includes/layouts/base.njk + sections/header.njk)
 */
defined( 'ABSPATH' ) || exit;
$gc_company = gc_company();
$gc_base    = gc_nav_base();
?><!doctype html>
<html <?php language_attributes(); ?> class="no-js">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'page' ); ?>>
<?php wp_body_open(); ?>
<?php gc_inline_svg( 'icons.svg' ); ?>
<a class="skip-link" href="#main"><?php echo gc_te( 'ui.skip' ); ?></a>
<header class="site-header" data-header>
	<div class="container site-header__inner">
		<a class="site-header__brand" href="<?php echo esc_url( gc_home_url() ); ?>" aria-label="<?php echo esc_attr( gc_t( 'ui.home' ) ); ?>">
			<?php gc_inline_svg( 'logo-compact.svg' ); ?>
		</a>

		<nav class="site-nav" id="site-nav" aria-label="<?php echo esc_attr( gc_t( 'ui.nav.label' ) ); ?>" data-nav>
			<ul class="site-nav__list">
				<li class="site-nav__item"><a class="site-nav__link" href="<?php echo esc_attr( $gc_base ); ?>#services" data-nav-link><?php echo gc_te( 'ui.nav.services' ); ?></a></li>
				<li class="site-nav__item"><a class="site-nav__link" href="<?php echo esc_attr( $gc_base ); ?>#why-us" data-nav-link><?php echo gc_te( 'ui.nav.why' ); ?></a></li>
				<li class="site-nav__item"><a class="site-nav__link" href="<?php echo esc_attr( $gc_base ); ?>#contact" data-nav-link><?php echo gc_te( 'ui.nav.contact' ); ?></a></li>
			</ul>
			<div class="site-nav__extra">
				<?php get_template_part( 'template-parts/lang-switcher', null, [ 'mod' => 'menu' ] ); ?>
				<?php if ( $gc_company['phone_display'] ) : ?>
				<a class="btn btn--accent site-nav__call" href="tel:<?php echo esc_attr( $gc_company['phone_href'] ); ?>"><?php echo gc_icon( 'phone' ); ?><span><?php echo esc_html( $gc_company['phone_display'] ); ?></span></a>
				<?php endif; ?>
			</div>
		</nav>

		<div class="site-header__actions">
			<?php get_template_part( 'template-parts/lang-menu' ); ?>
			<button class="icon-btn theme-toggle" type="button" data-theme-toggle
				data-label-dark="<?php echo esc_attr( gc_t( 'ui.themeToDark' ) ); ?>" data-label-light="<?php echo esc_attr( gc_t( 'ui.themeToLight' ) ); ?>"
				aria-label="<?php echo esc_attr( gc_t( 'ui.themeToDark' ) ); ?>">
				<?php echo gc_icon( 'moon', 'theme-toggle__icon theme-toggle__icon--moon' ) . gc_icon( 'sun', 'theme-toggle__icon theme-toggle__icon--sun' ); ?>
			</button>
			<?php if ( $gc_company['phone_display'] ) : ?>
			<a class="btn btn--accent btn--sm site-header__call" href="tel:<?php echo esc_attr( $gc_company['phone_href'] ); ?>" title="<?php echo esc_attr( $gc_company['phone_display'] ); ?>">
				<?php echo gc_icon( 'phone' ); ?><span class="site-header__call-text"><span class="visually-hidden"><?php echo gc_te( 'ui.call' ); ?>: </span><?php echo esc_html( $gc_company['phone_display'] ); ?></span>
			</a>
			<?php endif; ?>
			<button class="icon-btn site-header__burger" type="button" aria-controls="site-nav" aria-expanded="false"
				data-nav-toggle data-label-open="<?php echo esc_attr( gc_t( 'ui.menuOpen' ) ); ?>" data-label-close="<?php echo esc_attr( gc_t( 'ui.menuClose' ) ); ?>" aria-label="<?php echo esc_attr( gc_t( 'ui.menuOpen' ) ); ?>">
				<?php echo gc_icon( 'menu', 'site-header__burger-open' ) . gc_icon( 'close', 'site-header__burger-close' ); ?>
			</button>
		</div>
	</div>
</header>
