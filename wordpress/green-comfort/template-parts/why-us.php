<?php
defined( 'ABSPATH' ) || exit;
$gc_items   = (array) gc_field( 'why_items', false, [] );
$gc_clients = array_filter( (array) gc_field( 'clients', 'option', [] ), static fn( $c ) => ! empty( $c['logo'] ) );
/* Decorative air bubbles: x%, size px, duration s, delay s, colour, static y% (reduced motion) */
$gc_dots = [
	[ 6, 14, 11, 0, 'mint', 22 ], [ 18, 8, 9, -4, 'sky', 70 ], [ 31, 18, 13, -8, 'warm', 40 ],
	[ 47, 10, 10, -2, 'mint', 85 ], [ 58, 22, 15, -11, 'sky', 15 ], [ 71, 9, 8, -6, 'warm', 60 ],
	[ 83, 16, 12, -3, 'mint', 35 ], [ 93, 11, 10, -9, 'sky', 78 ],
];
?>
<section class="section why-us" id="why-us" aria-labelledby="why-us-title">
	<div class="container">
		<header class="section-head">
			<p class="eyebrow"><?php echo gc_text( gc_field( 'why_eyebrow' ) ); ?></p>
			<h2 class="section-head__title" id="why-us-title"><?php echo gc_text( gc_field( 'why_title' ) ); ?></h2>
		</header>
		<ul class="why-us__grid">
			<?php foreach ( $gc_items as $item ) : ?>
			<li class="why-card">
				<span class="why-card__icon"><?php echo gc_icon( $item['icon'] ?: 'check' ); ?></span>
				<h3 class="why-card__title"><?php echo gc_text( $item['title'] ); ?></h3>
				<p class="why-card__text"><?php echo gc_text( $item['text'] ); ?></p>
			</li>
			<?php endforeach; ?>
		</ul>

		<?php if ( $gc_clients ) : ?>
		<div class="clients">
			<div class="clients__air" aria-hidden="true">
				<?php foreach ( $gc_dots as $d ) : ?>
				<span class="clients__dot clients__dot--<?php echo esc_attr( $d[4] ); ?>" style="<?php echo esc_attr( "--x:{$d[0]}%;--s:{$d[1]}px;--d:{$d[2]}s;--delay:{$d[3]}s;--y:{$d[5]}%" ); ?>"></span>
				<?php endforeach; ?>
			</div>
			<div class="clients__intro">
				<p class="eyebrow"><?php echo gc_text( gc_field( 'clients_eyebrow' ) ); ?></p>
				<p class="clients__text"><?php echo gc_text( gc_field( 'clients_text' ) ); ?></p>
			</div>
			<ul class="clients__list" aria-label="<?php echo esc_attr( gc_field( 'clients_eyebrow' ) ); ?>">
				<?php foreach ( $gc_clients as $c ) : ?>
				<li class="client-bubble"<?php echo ! empty( $c['bg'] ) && preg_match( '/^#[0-9a-f]{3,8}$/i', $c['bg'] ) ? ' style="--bubble-bg: ' . esc_attr( $c['bg'] ) . '"' : ''; ?>>
					<?php
					$gc_logo = gc_picture( (int) $c['logo'], 'medium', [ 'class' => 'client-bubble__logo', 'alt' => $c['name'], 'sizes' => '10rem', 'loading' => 'lazy' ] );
					echo $c['url'] ? '<a class="client-bubble__link" href="' . esc_url( $c['url'] ) . '" rel="noopener" target="_blank">' . $gc_logo . '</a>' : $gc_logo; // phpcs:ignore
					?>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php endif; ?>
	</div>
</section>
