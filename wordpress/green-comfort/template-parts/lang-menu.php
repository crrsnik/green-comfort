<?php
/**
 * Language dropdown for the desktop header (native <details>; lang-menu.js adds outside-click / Escape closing).
 */
defined( 'ABSPATH' ) || exit;
?>
<details class="lang-menu" data-lang-menu>
	<summary class="lang-menu__toggle">
		<?php echo gc_icon( 'globe', 'lang-menu__globe' ); ?>
		<span aria-hidden="true"><?php echo esc_html( strtoupper( gc_lang() ) ); ?></span>
		<span class="visually-hidden"><?php echo gc_te( 'ui.language' ); ?>: <?php echo esc_html( gc_current_language_name() ); ?></span>
		<?php echo gc_icon( 'chevron-down', 'lang-menu__chevron' ); ?>
	</summary>
	<nav class="lang-menu__panel" aria-label="<?php echo esc_attr( gc_t( 'ui.language' ) ); ?>">
		<ul class="lang-menu__list">
			<?php foreach ( gc_languages() as $l ) : ?>
			<li>
				<a class="lang-menu__link" href="<?php echo esc_url( $l['url'] ); ?>" hreflang="<?php echo esc_attr( $l['code'] ); ?>" lang="<?php echo esc_attr( $l['code'] ); ?>" data-lang-link<?php echo $l['current'] ? ' aria-current="page"' : ''; ?>>
					<span class="lang-menu__name"><?php echo esc_html( $l['name'] ); ?></span>
					<span class="lang-menu__code" aria-hidden="true"><?php echo esc_html( $l['label'] ); ?></span>
				</a>
			</li>
			<?php endforeach; ?>
		</ul>
	</nav>
</details>
