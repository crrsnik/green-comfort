<?php
defined( 'ABSPATH' ) || exit;
$gc_steps = (array) gc_field( 'process_steps', false, [] );
?>
<section class="section process" id="process" aria-labelledby="process-title">
	<div class="container">
		<header class="section-head">
			<p class="eyebrow"><?php echo gc_text( gc_field( 'process_eyebrow' ) ); ?></p>
			<h2 class="section-head__title" id="process-title"><?php echo gc_text( gc_field( 'process_title' ) ); ?></h2>
		</header>
		<ol class="process__steps">
			<?php foreach ( $gc_steps as $i => $step ) : ?>
			<li class="process__step">
				<span class="process__num" aria-hidden="true"><?php echo esc_html( gc_pad2( $i + 1 ) ); ?></span>
				<h3 class="process__title"><?php echo gc_text( $step['title'] ); ?></h3>
				<p class="process__text"><?php echo gc_text( $step['text'] ); ?></p>
			</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
