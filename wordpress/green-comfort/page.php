<?php
/**
 * Regular page (privacy policy, legal notice…). Same layout as the static /privacy/ page:
 * every <h2> in the content gets a number and an entry in the table of contents.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();

$gc_content = apply_filters( 'the_content', get_the_content() );
$gc_toc     = [];
$gc_n       = 0;
$gc_content = preg_replace_callback(
	'#<h2([^>]*)>(.*?)</h2>#is',
	static function ( $m ) use ( &$gc_toc, &$gc_n ) {
		$gc_n++;
		$text = trim( wp_strip_all_tags( $m[2] ) );
		$id   = preg_match( '/\sid="([^"]+)"/', $m[1], $idm ) ? $idm[1] : 'section-' . $gc_n;
		$gc_toc[] = [ $id, $text ];
		return sprintf(
			'</section><section class="legal__section" id="%1$s" aria-labelledby="%1$s-title"><h2 class="legal__h2" id="%1$s-title"><span class="legal__num" aria-hidden="true">%2$s</span>%3$s</h2>',
			esc_attr( $id ),
			gc_pad2( $gc_n ),
			$m[2]
		);
	},
	$gc_content
);
// Content before the first heading becomes the intro; wrap the rest in sections.
$gc_parts = explode( '</section>', $gc_content, 2 );
$gc_intro = trim( $gc_parts[0] );
$gc_body  = isset( $gc_parts[1] ) ? $gc_parts[1] . '</section>' : '';
?>
<main id="main" tabindex="-1" class="legal">
	<div class="container legal__inner">
		<header class="legal__head">
			<h1 class="legal__title"><?php echo gc_text( get_the_title() ); ?></h1>
			<p class="legal__updated"><?php echo gc_te( 'ui.updated' ); ?> <time datetime="<?php echo esc_attr( get_the_modified_date( 'Y-m-d' ) ); ?>"><?php echo esc_html( get_the_modified_date() ); ?></time></p>
			<?php if ( $gc_intro ) : ?>
			<div class="legal__intro"><?php echo $gc_intro; // phpcs:ignore -- post content ?></div>
			<?php endif; ?>
		</header>

		<?php if ( count( $gc_toc ) > 2 ) : ?>
		<nav class="legal__toc" aria-labelledby="legal-toc-title">
			<h2 class="visually-hidden" id="legal-toc-title"><?php echo gc_text( get_the_title() ); ?></h2>
			<ol class="legal__toc-list">
				<?php foreach ( $gc_toc as [ $id, $text ] ) : ?>
				<li><a href="#<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $text ); ?></a></li>
				<?php endforeach; ?>
			</ol>
		</nav>
		<?php endif; ?>

		<div class="legal__body"><?php echo $gc_body ?: ''; // phpcs:ignore -- post content ?></div>

		<p class="legal__back"><a class="btn btn--primary" href="<?php echo esc_url( gc_home_url() ); ?>"><?php echo gc_te( 'ui.back' ); ?></a></p>
	</div>
</main>
<?php
get_footer();
