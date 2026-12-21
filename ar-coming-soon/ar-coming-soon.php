<?php
/**
 * Plugin Name:       A.R. Coming Soon
 * Description:       „Coming soon“ page in the A.R. ASCENDANCY design. Switch it on and off under Settings → Coming Soon. Logged-in editors keep seeing the real website; Impressum and Datenschutz stay reachable.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            PENAXIS
 * License:           GPL-2.0-or-later
 * Text Domain:       ar-coming-soon
 *
 * @package ar-coming-soon
 */

defined( 'ABSPATH' ) || exit;

define( 'ARCS_VERSION', '1.0.0' );
define( 'ARCS_DIR', __DIR__ );
define( 'ARCS_URL', plugin_dir_url( __FILE__ ) );
define( 'ARCS_COOKIE', 'arcs_preview' );

/** Settings with their defaults (texts in du-form, as on the website). */
function arcs_defaults() {
	return array(
		'active'      => 0,
		'headline_de' => 'Eine neue Realität entsteht.',
		'headline_en' => 'A new reality is taking shape.',
		'text_de'     => 'Hier entsteht die neue Website von A.R. ASCENDANCY. Bis dahin erreichst du mich jederzeit per E-Mail oder auf LinkedIn.',
		'text_en'     => 'The new A.R. ASCENDANCY website is on its way. Until then, you can reach me any time by e-mail or on LinkedIn.',
		'newsletter'  => 0,
		'key'         => '',
	);
}

function arcs_options() {
	$o = get_option( 'arcs_options', array() );
	return wp_parse_args( is_array( $o ) ? $o : array(), arcs_defaults() );
}

function arcs_is_active() {
	return (bool) arcs_options()['active'];
}

/** The secret of the guest preview link (made once, can be renewed in the settings). */
function arcs_key() {
	$o = arcs_options();
	if ( '' === $o['key'] ) {
		$o['key'] = wp_generate_password( 20, false );
		update_option( 'arcs_options', $o );
	}
	return $o['key'];
}

function arcs_preview_url() {
	return add_query_arg( 'vorschau', arcs_key(), home_url( '/' ) );
}

/** Current language: Polylang first, then the site language. */
function arcs_lang() {
	if ( function_exists( 'pll_current_language' ) ) {
		$l = pll_current_language( 'slug' );
		if ( $l ) {
			return 'en' === $l ? 'en' : 'de';
		}
	}
	return 0 === strpos( get_locale(), 'en' ) ? 'en' : 'de';
}

/** Fixed small texts. */
function arcs_t( $key, $lang ) {
	$t = array(
		'de' => array(
			'label'    => 'Bald verfügbar',
			'mail'     => 'E-Mail',
			'imprint'  => 'Impressum',
			'privacy'  => 'Datenschutz',
			'title'    => 'Bald verfügbar',
			'nl_title' => 'Erfahre zuerst, wenn es so weit ist.',
		),
		'en' => array(
			'label'    => 'Coming soon',
			'mail'     => 'E-mail',
			'imprint'  => 'Legal notice',
			'privacy'  => 'Privacy',
			'title'    => 'Coming soon',
			'nl_title' => 'Be the first to know when it is ready.',
		),
	);
	return $t[ $lang ][ $key ] ?? $t['de'][ $key ];
}

/** Address of a theme page (Impressum, Datenschutz, start page) in a language, or ''. */
function arcs_page( $base, $lang ) {
	if ( function_exists( 'ara_page_url' ) ) {
		return (string) ara_page_url( $base, $lang );
	}
	if ( 'privacy' === $base ) {
		return (string) get_privacy_policy_url();
	}
	if ( 'home' === $base ) {
		return function_exists( 'pll_home_url' ) ? pll_home_url( $lang ) : home_url( '/' );
	}
	return '';
}

/** Pages that stay reachable: Impressum and Datenschutz in both languages (required by law in Germany). */
function arcs_open_page_ids() {
	$ids = array();
	if ( function_exists( 'ara_page_id' ) ) {
		foreach ( array( 'legal', 'privacy' ) as $base ) {
			foreach ( array( 'de', 'en' ) as $lang ) {
				$id = (int) ara_page_id( $base, $lang );
				if ( $id ) {
					$ids[] = $id;
				}
			}
		}
	}
	$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( $privacy ) {
		$ids[] = $privacy;
	}
	return array_unique( (array) apply_filters( 'arcs_open_pages', $ids ) );
}

/** Colours from the theme's Customizer (so they follow her brand colours), with the design's defaults. */
function arcs_color( $slug, $fallback ) {
	return function_exists( 'ara_color' ) ? ara_color( $slug ) : $fallback;
}

/** Guest preview: ?vorschau=KEY sets a cookie for 30 days, then the clean address is loaded. */
add_action(
	'init',
	function () {
		if ( ! isset( $_GET['vorschau'] ) || ! arcs_is_active() ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$given = sanitize_text_field( wp_unslash( $_GET['vorschau'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( hash_equals( arcs_key(), $given ) ) {
			setcookie( ARCS_COOKIE, wp_hash( arcs_key() ), array( 'expires' => time() + 30 * DAY_IN_SECONDS, 'path' => COOKIEPATH ? COOKIEPATH : '/', 'domain' => COOKIE_DOMAIN, 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
			wp_safe_redirect( remove_query_arg( 'vorschau' ) );
			exit;
		}
	}
);

function arcs_has_preview() {
	return isset( $_COOKIE[ ARCS_COOKIE ] ) && hash_equals( wp_hash( arcs_key() ), (string) $_COOKIE[ ARCS_COOKIE ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
}

/** Who sees the coming soon page instead of the website. */
function arcs_applies() {
	if ( ! arcs_is_active() || is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	if ( current_user_can( 'edit_posts' ) || arcs_has_preview() || is_robots() || is_favicon() ) {
		return false;
	}
	if ( is_singular() && in_array( (int) get_queried_object_id(), arcs_open_page_ids(), true ) ) {
		return false;
	}
	return (bool) apply_filters( 'arcs_applies', true );
}

add_action(
	'template_redirect',
	function () {
		if ( ! arcs_applies() ) {
			return;
		}
		/* 503 + Retry-After: search engines treat the site as "back soon" and keep nothing of this page */
		status_header( 503 );
		header( 'Retry-After: 86400' );
		nocache_headers();
		$lang = arcs_lang();
		include ARCS_DIR . '/template.php';
		exit;
	},
	0
);

/* Logged-in editors: a clear mark in the admin bar while the page is on */
add_action(
	'admin_bar_menu',
	function ( WP_Admin_Bar $bar ) {
		if ( ! arcs_is_active() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'arcs',
				'title' => '<span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#d2b799;margin-right:6px"></span>Coming Soon: AN',
				'href'  => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=arcs' ) : '',
				'meta'  => array( 'title' => 'Besucher sehen die „Bald verfügbar“-Seite. Du siehst die Website, weil du angemeldet bist.' ),
			)
		);
	},
	100
);

/* ───── Settings → Coming Soon ───── */

add_action(
	'admin_menu',
	function () {
		add_options_page( 'Coming Soon', 'Coming Soon', 'manage_options', 'arcs', 'arcs_settings_page' );
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=arcs' ) ) . '">Einstellungen</a>' );
		return $links;
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'arcs',
			'arcs_options',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'arcs_sanitize',
			)
		);
	}
);

function arcs_sanitize( $in ) {
	$old = arcs_options();
	$in  = is_array( $in ) ? $in : array();
	$out = array(
		'active'     => empty( $in['active'] ) ? 0 : 1,
		'newsletter' => empty( $in['newsletter'] ) ? 0 : 1,
		'key'        => ! empty( $in['new_key'] ) ? wp_generate_password( 20, false ) : ( isset( $in['key'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) $in['key'] ) : $old['key'] ),
	);
	foreach ( array( 'headline_de', 'headline_en' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : $old[ $k ];
	}
	foreach ( array( 'text_de', 'text_en' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? sanitize_textarea_field( $in[ $k ] ) : $old[ $k ];
	}
	return $out;
}

function arcs_newsletter_available() {
	return function_exists( 'ara_newsletter_submit' );
}

function arcs_settings_page() {
	$o    = arcs_options();
	$name = 'arcs_options';
	?>
	<div class="wrap">
		<h1>Coming Soon</h1>
		<p>Solange die Seite eingeschaltet ist, sehen Besucher nur die „Bald verfügbar“-Seite im Design von A.R. ASCENDANCY.
		Wer im WordPress angemeldet ist (Redakteur oder Administrator), sieht weiterhin die ganze Website.
		Impressum und Datenschutz bleiben für alle erreichbar.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'arcs' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Status</th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[active]" value="1" <?php checked( $o['active'] ); ?>/> <strong>Coming-Soon-Seite einschalten</strong></label>
					<p class="description">Zum Launch einfach das Häkchen entfernen und speichern.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="arcs-hde">Überschrift (DE)</label></th>
					<td><input id="arcs-hde" class="large-text" type="text" name="<?php echo esc_attr( $name ); ?>[headline_de]" value="<?php echo esc_attr( $o['headline_de'] ); ?>"/></td>
				</tr>
				<tr>
					<th scope="row"><label for="arcs-tde">Text (DE)</label></th>
					<td><textarea id="arcs-tde" class="large-text" rows="3" name="<?php echo esc_attr( $name ); ?>[text_de]"><?php echo esc_textarea( $o['text_de'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><label for="arcs-hen">Headline (EN)</label></th>
					<td><input id="arcs-hen" class="large-text" type="text" name="<?php echo esc_attr( $name ); ?>[headline_en]" value="<?php echo esc_attr( $o['headline_en'] ); ?>"/></td>
				</tr>
				<tr>
					<th scope="row"><label for="arcs-ten">Text (EN)</label></th>
					<td><textarea id="arcs-ten" class="large-text" rows="3" name="<?php echo esc_attr( $name ); ?>[text_en]"><?php echo esc_textarea( $o['text_en'] ); ?></textarea>
					<p class="description">Die englische Seite erscheint unter /en/ (mit Polylang).</p></td>
				</tr>
				<tr>
					<th scope="row">Newsletter</th>
					<td>
						<?php if ( arcs_newsletter_available() ) : ?>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[newsletter]" value="1" <?php checked( $o['newsletter'] ); ?>/> Anmeldeformular zeigen (Mailchimp, wie auf der Blogseite)</label>
							<p class="description">Nutzt die Mailchimp-Verbindung des Themes (Double-Opt-in). Ohne verbundenes Mailchimp erscheint der Hinweis, dass die Anmeldung mit dem Launch freigeschaltet wird.</p>
						<?php else : ?>
							<p class="description">Nur mit dem Theme A.R. ASCENDANCY verfügbar.</p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row">Vorschau-Link für Gäste</th>
					<td><input type="text" class="large-text code" readonly value="<?php echo esc_attr( arcs_preview_url() ); ?>" onclick="this.select()"/>
					<p class="description">Wer diesen Link öffnet, sieht 30 Tage lang die echte Website, ohne Anmeldung (z. B. zum Zeigen vor dem Launch).</p>
					<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[new_key]" value="1"/> Neuen Link erzeugen (der alte gilt dann nicht mehr)</label></td>
				</tr>
			</table>
			<?php submit_button( 'Speichern' ); ?>
		</form>
		<p><a href="<?php echo esc_url( add_query_arg( 'arcs-ansicht', '1', home_url( '/' ) ) ); ?>" target="_blank" rel="noopener">So sieht die Seite für Besucher aus →</a></p>
	</div>
	<?php
}

/* Admins can look at the page itself: /?arcs-ansicht=1 (also while it is switched off) */
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['arcs-ansicht'] ) || ! current_user_can( 'edit_posts' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		nocache_headers();
		$lang = arcs_lang();
		include ARCS_DIR . '/template.php';
		exit;
	},
	0
);
