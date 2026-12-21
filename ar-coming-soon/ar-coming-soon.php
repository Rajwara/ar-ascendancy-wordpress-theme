<?php
/**
 * Plugin Name:       A.R. Coming Soon
 * Description:       „Coming soon“ page in the A.R. ASCENDANCY design. Switch it on and off under Settings → Coming Soon. Logged-in editors keep seeing the real website; Impressum and Datenschutz stay readable inside the page. Optional countdown and login link.
 * Version:           1.1.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            PENAXIS
 * License:           GPL-2.0-or-later
 * Text Domain:       ar-coming-soon
 *
 * @package ar-coming-soon
 */

defined( 'ABSPATH' ) || exit;

define( 'ARCS_VERSION', '1.1.0' );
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
		'launch'      => '',
		'auto_off'    => 0,
		'login'       => 1,
		'login_url'   => '',
	);
}

function arcs_options() {
	$o = get_option( 'arcs_options', array() );
	return wp_parse_args( is_array( $o ) ? $o : array(), arcs_defaults() );
}

/** Launch time as a timestamp (from the countdown setting, in the site's time zone), or 0. */
function arcs_launch_ts() {
	$v = arcs_options()['launch'];
	if ( ! $v ) {
		return 0;
	}
	$d = DateTime::createFromFormat( 'Y-m-d\\TH:i', $v, wp_timezone() );
	return $d ? $d->getTimestamp() : 0;
}

/** Switched on, and (with "switch off automatically") the countdown has not run out yet. */
function arcs_is_active() {
	$o = arcs_options();
	if ( ! $o['active'] ) {
		return false;
	}
	$ts = arcs_launch_ts();
	return ! ( $o['auto_off'] && $ts && time() >= $ts );
}

function arcs_login_url() {
	$u = arcs_options()['login_url'];
	return $u ? $u : wp_login_url();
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
			'login'    => 'Anmelden',
			'back'     => 'Zurück',
			'units'    => array( 'Tage', 'Stunden', 'Minuten', 'Sekunden' ),
			'count'    => 'Noch',
			'nl_title' => 'Erfahre zuerst, wenn es so weit ist.',
		),
		'en' => array(
			'label'    => 'Coming soon',
			'mail'     => 'E-mail',
			'imprint'  => 'Legal notice',
			'privacy'  => 'Privacy',
			'title'    => 'Coming soon',
			'login'    => 'Log in',
			'back'     => 'Back',
			'units'    => array( 'Days', 'Hours', 'Minutes', 'Seconds' ),
			'count'    => 'Launching in',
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
	return (bool) apply_filters( 'arcs_applies', true );
}

add_action(
	'template_redirect',
	function () {
		if ( ! arcs_applies() ) {
			return;
		}
		arcs_no_store();
		$lang       = arcs_lang();
		$arcs_legal = null;
		/* Impressum and Datenschutz stay readable (required in Germany), but inside this page's own frame:
		   no site menu, so nothing leads on to the rest of the website */
		if ( is_singular() && in_array( (int) get_queried_object_id(), arcs_open_page_ids(), true ) ) {
			$arcs_legal = get_queried_object();
			status_header( 200 );
		} else {
			/* 503 + Retry-After: search engines treat the site as "back soon" and keep nothing of this page */
			$ts = arcs_launch_ts();
			status_header( 503 );
			header( 'Retry-After: ' . ( $ts > time() ? max( 600, $ts - time() ) : 86400 ) );
		}
		include ARCS_DIR . '/template.php';
		exit;
	},
	0
);

/** Never keep this page in a cache (browser, server or caching plugin): switching on and off works at once. */
function arcs_no_store() {
	foreach ( array( 'DONOTCACHEPAGE', 'DONOTCACHEOBJECT', 'DONOTCDN' ) as $c ) {
		if ( ! defined( $c ) ) {
			define( $c, true );
		}
	}
	nocache_headers();
	header( 'Cache-Control: no-cache, no-store, must-revalidate, max-age=0, private', true );
}

/**
 * Switching on or off (or any change): empty the page caches, so no visitor gets a stored copy of the
 * old state. Covers WordPress's own object cache and the common caching plugins, where installed.
 */
function arcs_purge_caches() {
	wp_cache_flush();
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache(); // WP Super Cache
	}
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all(); // W3 Total Cache
	}
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain(); // WP Rocket
	}
	if ( has_action( 'litespeed_purge_all' ) ) {
		do_action( 'litespeed_purge_all' ); // LiteSpeed Cache
	}
	if ( class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' ) ) {
		autoptimizeCache::clearall();
	}
	if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		sg_cachepress_purge_cache();
	}
	do_action( 'arcs_purge_caches' );
}
add_action( 'update_option_arcs_options', 'arcs_purge_caches' );
add_action( 'add_option_arcs_options', 'arcs_purge_caches' );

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
		'auto_off'   => empty( $in['auto_off'] ) ? 0 : 1,
		'login'      => empty( $in['login'] ) ? 0 : 1,
		'login_url'  => isset( $in['login_url'] ) ? esc_url_raw( trim( $in['login_url'] ) ) : $old['login_url'],
		'launch'     => ( isset( $in['launch'] ) && preg_match( '/^\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}$/', $in['launch'] ) ) ? $in['launch'] : ( isset( $in['launch'] ) ? '' : $old['launch'] ),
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
		Impressum und Datenschutz bleiben für alle lesbar, aber im Rahmen der Coming-Soon-Seite, ohne Menü zur übrigen Website.</p>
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
					<th scope="row"><label for="arcs-launch">Countdown bis</label></th>
					<td><input id="arcs-launch" type="datetime-local" name="<?php echo esc_attr( $name ); ?>[launch]" value="<?php echo esc_attr( $o['launch'] ); ?>"/>
					<button type="button" class="button" onclick="document.getElementById('arcs-launch').value='<?php echo esc_js( wp_date( 'Y-m-d\\TH:i', time() + DAY_IN_SECONDS ) ); ?>'">In 24 Stunden</button>
					<button type="button" class="button-link" onclick="document.getElementById('arcs-launch').value=''">Kein Countdown</button>
					<p class="description">Zeigt Besuchern Tage, Stunden, Minuten und Sekunden bis zu diesem Zeitpunkt (Zeitzone der Website: <?php echo esc_html( wp_timezone_string() ); ?>, siehe Einstellungen → Allgemein). Leer lassen für keinen Countdown.</p>
					<?php if ( arcs_launch_ts() && arcs_launch_ts() <= time() ) : ?><p class="description" style="color:#b32d2e">Dieser Zeitpunkt ist schon vorbei: Besucher sehen keinen Countdown mehr.</p><?php endif; ?>
					<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[auto_off]" value="1" <?php checked( $o['auto_off'] ); ?>/> Wenn der Countdown abgelaufen ist, die Coming-Soon-Seite automatisch ausschalten (die Website geht dann von selbst online)</label></td>
				</tr>
				<tr>
					<th scope="row">Login-Link</th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[login]" value="1" <?php checked( $o['login'] ); ?>/> „Anmelden“-Link unten auf der Seite zeigen</label>
					<p><input type="url" class="regular-text code" name="<?php echo esc_attr( $name ); ?>[login_url]" value="<?php echo esc_attr( $o['login_url'] ); ?>" placeholder="<?php echo esc_attr( wp_login_url() ); ?>"/></p>
					<p class="description">Leer lassen für die normale WordPress-Anmeldung. Nur ausfüllen, wenn die Login-Adresse geändert wurde (z. B. mit einem Sicherheits-Plugin).</p></td>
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
