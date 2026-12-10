<?php
/**
 * Newsletter: the design's form (components/Newsletter.tsx), sent to Mailchimp.
 *
 * Mailchimp is connected through the free plugin "MC4WP: Mailchimp for WordPress": enter the Mailchimp API key
 * under Mailchimp for WP → Mailchimp, then pick the audience under Appearance → Customize → A.R. ASCENDANCY →
 * Newsletter (if there is only one audience, it is used automatically). The theme keeps its own form, so the
 * design stays exactly as approved, in German and English. Sign-ups use double opt-in (status "pending") and
 * carry the first name (FNAME), the language and a tag "website-de" or "website-en".
 * Until Mailchimp is connected, the form shows the design's notice that sign-up opens at launch.
 */

defined( 'ABSPATH' ) || exit;

/** Mailchimp audience to use, or '' when Mailchimp is not connected yet. */
function ara_newsletter_list() {
	if ( ! function_exists( 'mc4wp_get_options' ) || ! class_exists( 'MC4WP_MailChimp' ) ) {
		return '';
	}
	$opts = mc4wp_get_options();
	if ( empty( $opts['api_key'] ) ) {
		return '';
	}
	$list = trim( (string) get_theme_mod( 'ara_mc_list', '' ) );
	if ( $list ) {
		return $list;
	}
	try {
		$lists = ( new MC4WP_MailChimp() )->get_lists();
	} catch ( Exception $e ) {
		return '';
	}
	return 1 === count( $lists ) ? (string) array_key_first( $lists ) : '';
}

function ara_newsletter_form() {
	static $n = 0;
	$sfx    = $n++ ? '-' . $n : '';
	$policy = ara_page_url( 'privacy' );
	// Result of a submit without JavaScript (see ara_newsletter_submit()).
	$key    = isset( $_GET['newsletter'] ) ? sanitize_key( wp_unslash( $_GET['newsletter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$notice = in_array( $key, array( 'nl_ok', 'nl_known', 'nl_inactive', 'nl_invalid', 'nl_error' ), true ) ? ara_t( $key ) : '';
	ob_start();
	?><form class="w-full ara-newsletter" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-error="<?php echo esc_attr( ara_t( 'nl_error' ) ); ?>"><div class="grid gap-6 sm:grid-cols-2 sm:gap-8"><div class="field-wrap"><label for="newsletter-name<?php echo esc_attr( $sfx ); ?>" class="label block text-brown-soft"><?php echo esc_html( ara_t( 'nl_name' ) ); ?></label><input id="newsletter-name<?php echo esc_attr( $sfx ); ?>" name="fname" type="text" class="field" placeholder="<?php echo esc_attr( ara_t( 'nl_name_ph' ) ); ?>" autocomplete="given-name" required="" value=""/></div><div class="field-wrap"><label for="newsletter-email<?php echo esc_attr( $sfx ); ?>" class="label block text-brown-soft"><?php echo esc_html( ara_t( 'nl_mail' ) ); ?></label><input id="newsletter-email<?php echo esc_attr( $sfx ); ?>" name="email" type="email" class="field" placeholder="<?php echo esc_attr( ara_t( 'nl_mail_ph' ) ); ?>" autocomplete="email" required="" value=""/></div></div><label for="newsletter-consent<?php echo esc_attr( $sfx ); ?>" class="consent mt-7 flex cursor-pointer items-start gap-3"><input id="newsletter-consent<?php echo esc_attr( $sfx ); ?>" name="consent" value="1" type="checkbox" class="consent-box" required=""/><span class="text-[0.84rem] leading-[1.65] text-brown-soft"><?php echo esc_html( ara_t( 'nl_consent_a' ) ); ?> <a href="<?php echo esc_url( $policy ? $policy : '#' ); ?>" class="underline decoration-gold-line underline-offset-4 transition-colors hover:text-brown"><?php echo esc_html( ara_t( 'nl_policy' ) ); ?></a><?php echo esc_html( ara_t( 'nl_consent_b' ) ); ?></span></label><input type="hidden" name="action" value="ara_newsletter"/><input type="hidden" name="lang" value="<?php echo esc_attr( ara_lang() ); ?>"/><input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'ara_newsletter' ) ); ?>"/><div class="ara-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off" value=""/></div><button type="submit" class="btn btn-champagne mt-8"><?php echo esc_html( ara_t( 'nl_button' ) ); ?><?php echo ara_arrow(); // phpcs:ignore ?></button><p class="mt-4 text-[0.78rem] leading-[1.6] text-brown-soft"><?php echo esc_html( ara_t( 'nl_optin' ) ); ?></p><p role="status" aria-live="polite" class="mt-5 min-h-[1lh] text-[0.9rem] text-brown-soft transition-opacity duration-500 <?php echo $notice ? 'opacity-100' : 'opacity-0'; ?>" data-shown="opacity-100" data-hidden="opacity-0"><?php echo $notice ? esc_html( $notice ) : ' '; ?></p></form><?php
	return ob_get_clean();
}

/** Sign-up (AJAX from the form; without JavaScript the browser lands back on the page). */
add_action( 'wp_ajax_ara_newsletter', 'ara_newsletter_submit' );
add_action( 'wp_ajax_nopriv_ara_newsletter', 'ara_newsletter_submit' );
function ara_newsletter_submit() {
	$lang  = ( isset( $_POST['lang'] ) && 'en' === $_POST['lang'] ) ? 'en' : 'de'; // phpcs:ignore WordPress.Security.NonceVerification
	$reply = function ( $ok, $key ) use ( $lang ) {
		$msg = ara_t( $key, $lang );
		if ( wp_doing_ajax() && ! empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) ) {
			wp_send_json( array( 'ok' => $ok, 'message' => $msg ) );
		}
		$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
		wp_safe_redirect( add_query_arg( 'newsletter', $key, $back ) . '#newsletter' );
		exit;
	};

	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'ara_newsletter' ) ) {
		$reply( false, 'nl_error' );
	}
	if ( ! empty( $_POST['website'] ) ) { // honeypot: bots fill every field
		$reply( true, 'nl_ok' );
	}
	$name    = sanitize_text_field( wp_unslash( $_POST['fname'] ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$consent = ! empty( $_POST['consent'] );
	if ( '' === $name || ! is_email( $email ) || ! $consent ) {
		$reply( false, 'nl_invalid' );
	}

	$list = ara_newsletter_list();
	if ( '' === $list ) {
		$reply( true, 'nl_inactive' ); // not connected yet: the design's launch notice
	}

	$mc     = new MC4WP_MailChimp();
	$result = $mc->list_subscribe(
		$list,
		$email,
		array(
			'status'       => 'pending',
			'merge_fields' => array( 'FNAME' => $name ),
			'language'     => $lang,
			'tags'         => array( 'website-' . $lang ),
			'ip_signup'    => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
		),
		false
	);
	if ( null === $result ) {
		if ( 214 === (int) $mc->get_error_code() ) {
			$reply( true, 'nl_known' );
		}
		error_log( 'A.R. newsletter: ' . $mc->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		$reply( false, 'nl_error' );
	}
	$reply( true, 'nl_ok' );
}

/** Customizer: Mailchimp audience. */
add_action(
	'customize_register',
	function ( WP_Customize_Manager $wp ) {
		$wp->add_section(
			'ara_newsletter',
			array(
				'title'       => __( 'Newsletter (Mailchimp)', 'ar-ascendancy' ),
				'panel'       => 'ara',
				'description' => __( '1. Plugin „MC4WP: Mailchimp for WordPress“ installieren und unter „Mailchimp for WP“ den API-Schlüssel eintragen. 2. Hier die Zielgruppe (Audience) wählen. Bei nur einer Zielgruppe wird sie automatisch verwendet.', 'ar-ascendancy' ),
			)
		);
		$choices = array( '' => __( '— automatisch —', 'ar-ascendancy' ) );
		if ( class_exists( 'MC4WP_MailChimp' ) && function_exists( 'mc4wp_get_options' ) && ! empty( mc4wp_get_options()['api_key'] ) ) {
			try {
				foreach ( ( new MC4WP_MailChimp() )->get_lists() as $id => $l ) {
					$choices[ $id ] = $l->name;
				}
			} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
			}
		}
		$wp->add_setting(
			'ara_mc_list',
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp->add_control(
			'ara_mc_list',
			array(
				'label'   => __( 'Mailchimp-Zielgruppe', 'ar-ascendancy' ),
				'section' => 'ara_newsletter',
				'type'    => 'select',
				'choices' => $choices,
			)
		);
	}
);
