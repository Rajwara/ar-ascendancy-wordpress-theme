<?php
/**
 * Google Analytics 4, only after consent (as the privacy policy promises, section 9).
 *
 * Appearance → Customize → A.R. ASCENDANCY → Analytics: enter the GA4 measurement ID (G-…). Without an ID the
 * site has no banner, no "Cookie-Einstellungen" link and loads nothing from Google.
 * With an ID: a small banner asks once (Ablehnen / Akzeptieren, equally prominent). Only after "Akzeptieren" is
 * Google's script loaded; before that, and after "Ablehnen", no request goes to Google and no cookie is set.
 * The choice is kept in the visitor's browser (localStorage, no cookie) for 12 months, then the banner asks again.
 * "Cookie-Einstellungen" in the footer reopens the banner; withdrawing consent deletes the _ga cookies.
 * The logic is consent() in assets/js/theme.js.
 */

defined( 'ABSPATH' ) || exit;

/** The GA4 measurement ID, or '' when analytics is not set up. */
function ara_ga_id() {
	return ara_sanitize_ga_id( get_theme_mod( 'ara_ga_id', '' ) );
}

function ara_sanitize_ga_id( $v ) {
	$v = strtoupper( trim( (string) $v ) );
	return preg_match( '/^G-[A-Z0-9]{4,20}$/', $v ) ? $v : '';
}

/** Footer link that reopens the banner (only when analytics is set up). */
function ara_consent_link( $class = '' ) {
	if ( ! ara_ga_id() ) {
		return;
	}
	printf( '<a href="#cookie-einstellungen" data-consent-open class="%1$s">%2$s</a>', esc_attr( $class ), esc_html( ara_t( 'ck_link' ) ) );
}

/* the banner, at the end of the page */
add_action(
	'wp_footer',
	function () {
		$id = ara_ga_id();
		if ( ! $id ) {
			return;
		}
		$policy = ara_page_url( 'privacy' );
		?><div id="ara-consent" class="consent-bar" tabindex="-1" role="dialog" aria-labelledby="ara-consent-t" aria-describedby="ara-consent-d" data-ga="<?php echo esc_attr( $id ); ?>" hidden><p id="ara-consent-t" class="label text-gold-line"><?php echo esc_html( ara_t( 'ck_link' ) ); ?></p><p id="ara-consent-d" class="consent-text"><?php echo esc_html( ara_t( 'ck_text' ) ); ?><?php if ( $policy ) : ?> <a href="<?php echo esc_url( $policy ); ?>"><?php echo esc_html( ara_t( 'nl_policy' ) ); ?></a>.<?php endif; ?></p><div class="consent-btns"><button type="button" class="btn" data-consent="denied"><?php echo esc_html( ara_t( 'ck_deny' ) ); ?></button><button type="button" class="btn" data-consent="granted"><?php echo esc_html( ara_t( 'ck_accept' ) ); ?></button></div></div><?php
	},
	5
);

/* Customizer: measurement ID */
add_action(
	'customize_register',
	function ( WP_Customize_Manager $wp ) {
		$wp->add_section(
			'ara_analytics',
			array(
				'title'       => __( 'Analytics (Google Analytics 4)', 'ar-ascendancy' ),
				'panel'       => 'ara',
				'description' => __( 'Mess-ID aus Google Analytics (Verwaltung → Datenstreams → Web), z. B. G-AB12CD34EF. Leer = kein Analytics, kein Cookie-Banner. Mit ID fragt ein Banner die Besucher; Google Analytics lädt nur nach „Akzeptieren“. In Google Analytics die Datenaufbewahrung auf 14 Monate stellen (wie in der Datenschutzerklärung).', 'ar-ascendancy' ),
			)
		);
		$wp->add_setting(
			'ara_ga_id',
			array(
				'default'           => '',
				'sanitize_callback' => 'ara_sanitize_ga_id',
			)
		);
		$wp->add_control(
			'ara_ga_id',
			array(
				'label'       => __( 'GA4-Mess-ID', 'ar-ascendancy' ),
				'section'     => 'ara_analytics',
				'type'        => 'text',
				'input_attrs' => array( 'placeholder' => 'G-XXXXXXXXXX' ),
			)
		);
	}
);
