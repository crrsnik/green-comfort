<?php
/**
 * Contact info + request form. The form posts to the theme's REST endpoint (inc/contact.php);
 * form.js validates inline and submits with fetch, without JS the browser posts directly.
 */
defined( 'ABSPATH' ) || exit;
$gc_company = gc_company();
$f  = static fn( $k ) => gc_t( 'contact.form.' . $k );
$fe = static fn( $k ) => esc_attr( gc_t( 'contact.form.' . $k ) );
$gc_sent = isset( $_GET['gc_sent'] ) ? sanitize_key( wp_unslash( $_GET['gc_sent'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- display only
?>
<section class="section contact" id="contact" aria-labelledby="contact-title">
	<div class="container contact__grid">
		<div class="contact__info">
			<p class="eyebrow"><?php echo gc_text( gc_field( 'contact_eyebrow' ) ); ?></p>
			<h2 class="section-head__title contact__title" id="contact-title"><?php echo gc_text( gc_field( 'contact_title' ) ); ?></h2>
			<p class="contact__lead"><?php echo gc_text( gc_field( 'contact_lead' ) ); ?></p>
			<?php if ( gc_field( 'contact_free_note' ) ) : ?>
			<p class="contact__note"><?php echo gc_icon( 'check', 'contact__note-icon' ); ?><?php echo gc_text( gc_field( 'contact_free_note' ) ); ?></p>
			<?php endif; ?>

			<?php if ( $gc_company['phone_display'] ) : ?>
			<a class="contact__phone" href="tel:<?php echo esc_attr( $gc_company['phone_href'] ); ?>">
				<span class="contact__phone-icon"><?php echo gc_icon( 'phone' ); ?></span>
				<span class="contact__phone-body">
					<span class="contact__label"><?php echo gc_te( 'contact.labels.phone' ); ?></span>
					<span class="contact__phone-number"><?php echo esc_html( $gc_company['phone_display'] ); ?></span>
				</span>
			</a>
			<?php endif; ?>

			<dl class="contact__list">
				<?php if ( $gc_company['email'] ) : ?>
				<div class="contact__row">
					<dt class="contact__label"><?php echo gc_icon( 'mail', 'contact__icon' ); ?><?php echo gc_te( 'contact.labels.email' ); ?></dt>
					<dd class="contact__value"><a href="mailto:<?php echo esc_attr( $gc_company['email'] ); ?>"><?php echo esc_html( $gc_company['email'] ); ?></a></dd>
				</div>
				<?php endif; ?>
				<?php if ( $gc_company['hours'] ) : ?>
				<div class="contact__row">
					<dt class="contact__label"><?php echo gc_icon( 'clock', 'contact__icon' ); ?><?php echo gc_te( 'contact.labels.hours' ); ?></dt>
					<dd class="contact__value"><?php echo esc_html( $gc_company['hours'] ); ?></dd>
				</div>
				<?php endif; ?>
				<?php if ( $gc_company['address'] ) : ?>
				<div class="contact__row">
					<dt class="contact__label"><?php echo gc_icon( 'pin', 'contact__icon' ); ?><?php echo gc_te( 'contact.labels.address' ); ?></dt>
					<dd class="contact__value"><address class="contact__address"><?php echo esc_html( $gc_company['address'] ); ?></address></dd>
				</div>
				<?php endif; ?>
			</dl>
		</div>

		<div class="contact__form-card">
			<h3 class="contact__form-title"><?php echo esc_html( $f( 'title' ) ); ?></h3>
			<form class="contact-form"<?php echo '1' === $gc_sent ? ' hidden' : ''; ?> action="<?php echo esc_url( gc_contact_action_url() ); ?>" method="POST" novalidate data-contact-form
				data-msg-summary="<?php echo $fe( 'errors.summary' ); ?>" data-msg-error="<?php echo $fe( 'errorText' ); ?>" data-label-sending="<?php echo $fe( 'sending' ); ?>">
				<input type="hidden" name="_language" value="<?php echo esc_attr( gc_lang() ); ?>">

				<div class="contact-form__row">
					<div class="field">
						<label class="field__label" for="cf-name"><?php echo esc_html( $f( 'name' ) ); ?></label>
						<input class="field__input" id="cf-name" name="name" type="text" autocomplete="name" required maxlength="120"
							aria-describedby="cf-name-error" data-msg-required="<?php echo $fe( 'errors.required' ); ?>">
						<p class="field__error" id="cf-name-error" data-field-error hidden></p>
					</div>
					<div class="field">
						<label class="field__label" for="cf-service"><?php echo esc_html( $f( 'service' ) ); ?></label>
						<div class="field__select-wrap">
							<select class="field__input field__select" id="cf-service" name="service" required
								aria-describedby="cf-service-error" data-msg-required="<?php echo $fe( 'errors.service' ); ?>">
								<option value=""><?php echo esc_html( $f( 'servicePlaceholder' ) ); ?></option>
								<?php foreach ( gc_services() as $s ) : ?>
								<option value="<?php echo esc_attr( get_the_title( $s ) ); ?>" data-slug="<?php echo esc_attr( gc_service_anchor( $s ) ); ?>"><?php echo esc_html( get_the_title( $s ) ); ?></option>
								<?php endforeach; ?>
								<option value="<?php echo $fe( 'serviceOther' ); ?>" data-slug="other"><?php echo esc_html( $f( 'serviceOther' ) ); ?></option>
							</select>
						</div>
						<p class="field__error" id="cf-service-error" data-field-error hidden></p>
					</div>
				</div>

				<fieldset class="field field--choice" aria-describedby="cf-method-hint">
					<legend class="field__label"><?php echo esc_html( gc_typo( $f( 'method' ) ) ); ?></legend>
					<div class="choice">
						<label class="choice__option">
							<input class="choice__input" type="radio" name="contact_method" value="<?php echo $fe( 'methodPhone' ); ?>" data-method="phone" checked>
							<?php echo gc_icon( 'phone', 'choice__icon' ); ?><span><?php echo esc_html( $f( 'methodPhone' ) ); ?></span>
						</label>
						<label class="choice__option">
							<input class="choice__input" type="radio" name="contact_method" value="<?php echo $fe( 'methodEmail' ); ?>" data-method="email">
							<?php echo gc_icon( 'mail', 'choice__icon' ); ?><span><?php echo esc_html( $f( 'methodEmail' ) ); ?></span>
						</label>
					</div>
					<p class="field__hint" id="cf-method-hint"><?php echo esc_html( gc_typo( $f( 'methodHint' ) ) ); ?></p>
				</fieldset>

				<div class="contact-form__row">
					<div class="field">
						<label class="field__label" for="cf-phone"><?php echo esc_html( $f( 'phone' ) ); ?> <span class="field__optional" data-optional-for="phone" hidden>(<?php echo esc_html( $f( 'optional' ) ); ?>)</span></label>
						<input class="field__input" id="cf-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" required maxlength="30"
							pattern="^\+?[0-9\s().\-]{8,}$" aria-describedby="cf-phone-error"
							data-msg-required="<?php echo $fe( 'errors.required' ); ?>" data-msg-pattern="<?php echo $fe( 'errors.phone' ); ?>">
						<p class="field__error" id="cf-phone-error" data-field-error hidden></p>
					</div>
					<div class="field">
						<label class="field__label" for="cf-email"><?php echo esc_html( $f( 'email' ) ); ?> <span class="field__optional" data-optional-for="email">(<?php echo esc_html( $f( 'optional' ) ); ?>)</span></label>
						<input class="field__input" id="cf-email" name="email" type="email" autocomplete="email" maxlength="160"
							aria-describedby="cf-email-error" data-msg-required="<?php echo $fe( 'errors.required' ); ?>" data-msg-type="<?php echo $fe( 'errors.email' ); ?>">
						<p class="field__error" id="cf-email-error" data-field-error hidden></p>
					</div>
				</div>

				<div class="field">
					<label class="field__label" for="cf-message"><?php echo esc_html( $f( 'message' ) ); ?> <span class="field__optional">(<?php echo esc_html( $f( 'optional' ) ); ?>)</span></label>
					<textarea class="field__input field__textarea" id="cf-message" name="message" rows="4" maxlength="3000"></textarea>
				</div>

				<div class="contact-form__hp" aria-hidden="true">
					<label for="cf-company"><?php echo esc_html( $f( 'honeypot' ) ); ?></label>
					<input id="cf-company" type="text" name="_gotcha" tabindex="-1" autocomplete="off">
				</div>

				<div class="field field--check">
					<input class="field__checkbox" id="cf-consent" name="consent" type="checkbox" value="yes" required
						aria-describedby="cf-consent-error" data-msg-required="<?php echo $fe( 'errors.consent' ); ?>">
					<label class="field__check-label" for="cf-consent"><?php echo esc_html( gc_typo( $f( 'consentBefore' ) ) ); ?><a href="<?php echo esc_url( gc_privacy_url() ); ?>"><?php echo esc_html( $f( 'consentLink' ) ); ?></a><?php echo esc_html( $f( 'consentAfter' ) ); ?></label>
					<p class="field__error" id="cf-consent-error" data-field-error hidden></p>
				</div>

				<p class="contact-form__alert" role="alert" data-form-alert<?php echo '0' === $gc_sent ? '' : ' hidden'; ?>><?php echo '0' === $gc_sent ? esc_html( $f( 'errorText' ) ) : ''; ?></p>

				<button class="btn btn--primary btn--lg contact-form__submit" type="submit" data-form-submit>
					<span data-submit-label><?php echo esc_html( $f( 'submit' ) ); ?></span><?php echo gc_icon( 'arrow-right', 'btn__icon' ); ?>
				</button>
			</form>

			<div class="contact-form__success" data-form-success tabindex="-1"<?php echo '1' === $gc_sent ? '' : ' hidden'; ?>>
				<span class="contact-form__success-icon"><?php echo gc_icon( 'check' ); ?></span>
				<p class="contact-form__success-title"><?php echo esc_html( gc_typo( $f( 'successTitle' ) ) ); ?></p>
				<p class="contact-form__success-text"><?php echo esc_html( gc_typo( $f( 'successText' ) ) ); ?></p>
			</div>
		</div>
	</div>
</section>
