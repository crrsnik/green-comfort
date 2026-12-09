<?php
/**
 * Inline language list (mobile menu, footer). Args: mod (BEM modifier).
 */
defined( 'ABSPATH' ) || exit;
$gc_mod = $args['mod'] ?? '';
?>
<nav class="lang-switch<?php echo $gc_mod ? ' lang-switch--' . esc_attr( $gc_mod ) : ''; ?>" aria-label="<?php echo esc_attr( gc_t( 'ui.language' ) ); ?>">
	<ul class="lang-switch__list">
		<?php foreach ( gc_languages() as $l ) : ?>
		<li class="lang-switch__item">
			<a class="lang-switch__link" href="<?php echo esc_url( $l['url'] ); ?>" hreflang="<?php echo esc_attr( $l['code'] ); ?>" lang="<?php echo esc_attr( $l['code'] ); ?>" data-lang-link<?php echo $l['current'] ? ' aria-current="page"' : ''; ?>>
				<span aria-hidden="true"><?php echo esc_html( $l['label'] ); ?></span><span class="visually-hidden"><?php echo esc_html( $l['name'] ); ?></span>
			</a>
		</li>
		<?php endforeach; ?>
	</ul>
</nav>
