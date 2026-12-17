<?php
/**
 * Languages: German (default) and English, through Polylang (free).
 *
 * The page content itself is translated page by page in Polylang. The few fixed texts the templates write
 * themselves (header, footer, blog labels, newsletter form) live here in both languages; the ones a client
 * may want to change are also editable under Appearance → Customize → "A.R. Texte".
 */

defined( 'ABSPATH' ) || exit;

/** Current language: "de" or "en". */
function ara_lang() {
	if ( function_exists( 'pll_current_language' ) ) {
		$l = pll_current_language( 'slug' );
		if ( $l ) {
			return 'en' === $l ? 'en' : 'de';
		}
	}
	if ( is_singular() && function_exists( 'pll_get_post_language' ) ) {
		$l = pll_get_post_language( get_queried_object_id(), 'slug' );
		if ( $l ) {
			return 'en' === $l ? 'en' : 'de';
		}
	}
	return 0 === strpos( get_locale(), 'en' ) ? 'en' : 'de';
}

/** The theme's fixed texts. Keys marked in ara_editable_texts() can be changed in the Customizer. */
function ara_texts() {
	return array(
		'de' => array(
			'tagline'        => 'Clarity - Decision - Ascent',
			'home_label'     => 'A.R. ASCENDANCY – Startseite',
			'main_nav'       => 'Hauptnavigation',
			'mobile_nav'     => 'Mobile Navigation',
			'lang'           => 'Sprache',
			'cta'            => 'Kostenfreies Erstgespräch',
			'cta_title'      => 'Link zu Calendly',
			'menu_open'      => 'Menü öffnen',
			'menu_close'     => 'Menü schließen',
			'to_de'          => 'Deutsche Version',
			'to_en'          => 'English version',
			'footer_line'    => 'Führungskräfte Coaching, Consulting, Mentoring & Strategic Advisory. Berlin.',
			'contact'        => 'Kontakt',
			'city'           => 'Berlin',
			'mail_label'     => 'E-Mail an %s',
			'yt_label'       => 'YouTube (Link folgt)',
			'yt_title'       => 'YouTube – Link folgt',
			'footer_nav'     => 'Fußzeilen-Navigation',
			'navigation'     => 'Navigation',
			'legal'          => 'Rechtliches',
			'copyright'      => '© 2026 A.R. ASCENDANCY · Alina Rogall',
			// blog
			'blog_title'     => 'Blog',
			'latest'         => 'Neuester Beitrag',
			'reading'        => '%d Min. Lesezeit',
			'read_more'      => 'Weiterlesen',
			'more_posts'     => 'Weitere Beiträge',
			'all_posts'      => 'Alle Beiträge',
			'no_posts'       => 'Hier erscheinen bald die ersten Beiträge.',
			'newer'          => 'Neuere Beiträge',
			'older'          => 'Ältere Beiträge',
			'nl_label'       => 'Newsletter',
			'nl_claim'       => 'Think consciously.<br>Stay connected.',
			// newsletter form
			'nl_name'        => 'Vorname',
			'nl_name_ph'     => 'Dein Vorname',
			'nl_mail'        => 'E-Mail',
			'nl_mail_ph'     => 'deine@adresse.de',
			'nl_consent_a'   => 'Ich möchte den Newsletter von A.R. ASCENDANCY erhalten und habe die',
			'nl_policy'      => 'Datenschutzerklärung',
			'nl_consent_b'   => ' gelesen. Ich kann die Einwilligung jederzeit widerrufen.',
			'nl_button'      => 'Join A.R. ASCENDANCY',
			'nl_optin'       => 'Double-Opt-in: Du bestätigst deine Anmeldung anschließend per E-Mail.',
			'nl_inactive'    => 'Die Anmeldung wird mit dem Launch der Website freigeschaltet.',
			'nl_ok'          => 'Fast geschafft: Bitte bestätige deine Anmeldung über den Link in der E-Mail, die wir dir gerade geschickt haben.',
			'nl_known'       => 'Diese E-Mail-Adresse ist bereits angemeldet. Danke!',
			'nl_error'       => 'Die Anmeldung hat leider nicht geklappt. Bitte versuche es später noch einmal.',
			'nl_invalid'     => 'Bitte gib deinen Vornamen und eine gültige E-Mail-Adresse ein und bestätige die Einwilligung.',
			'ck_link'        => 'Cookie-Einstellungen',
			'ck_text'        => 'Mit deiner Einwilligung nutzen wir Google Analytics, um zu verstehen, wie unsere Website genutzt wird. Dafür werden Cookies gesetzt, und Daten können an Google (auch in den USA) übermittelt werden. Ohne Einwilligung wird nichts geladen. Du kannst deine Entscheidung jederzeit über „Cookie-Einstellungen“ am Ende jeder Seite ändern. Mehr in der',
			'ck_deny'        => 'Ablehnen',
			'ck_accept'      => 'Akzeptieren',
			// 404
			'nf_label'       => 'Fehler 404',
			'nf_title'       => 'Diese Seite gibt es nicht.',
			'nf_text'        => 'Vielleicht wurde sie verschoben. Über die Startseite findest du alles Weitere.',
			'nf_button'      => 'Zur Startseite',
			'search_label'   => 'Suche',
		),
		'en' => array(
			'tagline'        => 'Clarity - Decision - Ascent',
			'home_label'     => 'A.R. ASCENDANCY – Home',
			'main_nav'       => 'Main navigation',
			'mobile_nav'     => 'Mobile navigation',
			'lang'           => 'Language',
			'cta'            => 'Free initial consultation',
			'cta_title'      => 'Link to Calendly',
			'menu_open'      => 'Open menu',
			'menu_close'     => 'Close menu',
			'to_de'          => 'Deutsche Version',
			'to_en'          => 'English version',
			'footer_line'    => 'Executive Coaching, Consulting, Mentoring & Strategic Advisory. Berlin.',
			'contact'        => 'Contact',
			'city'           => 'Berlin',
			'mail_label'     => 'E-mail to %s',
			'yt_label'       => 'YouTube (link to follow)',
			'yt_title'       => 'YouTube – link to follow',
			'footer_nav'     => 'Footer navigation',
			'navigation'     => 'Navigation',
			'legal'          => 'Legal',
			'copyright'      => '© 2026 A.R. ASCENDANCY · Alina Rogall',
			'blog_title'     => 'Blog',
			'latest'         => 'Latest article',
			'reading'        => '%d min read',
			'read_more'      => 'Read more',
			'more_posts'     => 'More articles',
			'all_posts'      => 'All articles',
			'no_posts'       => 'The first articles will appear here soon.',
			'newer'          => 'Newer articles',
			'older'          => 'Older articles',
			'nl_label'       => 'Newsletter',
			'nl_claim'       => 'Think consciously.<br>Stay connected.',
			'nl_name'        => 'First name',
			'nl_name_ph'     => 'Your first name',
			'nl_mail'        => 'E-mail',
			'nl_mail_ph'     => 'you@example.com',
			'nl_consent_a'   => 'I would like to receive the A.R. ASCENDANCY newsletter and have read the',
			'nl_policy'      => 'privacy policy',
			'nl_consent_b'   => '. I can withdraw my consent at any time.',
			'nl_button'      => 'Join A.R. ASCENDANCY',
			'nl_optin'       => 'Double opt-in: you then confirm your subscription by e-mail.',
			'nl_inactive'    => 'Sign-up will be activated when the website launches.',
			'nl_ok'          => 'Almost there: please confirm your subscription with the link in the e-mail we have just sent you.',
			'nl_known'       => 'This e-mail address is already subscribed. Thank you!',
			'nl_error'       => 'Unfortunately the sign-up did not work. Please try again later.',
			'nl_invalid'     => 'Please enter your first name and a valid e-mail address and confirm your consent.',
			'ck_link'        => 'Cookie settings',
			'ck_text'        => 'With your consent we use Google Analytics to understand how our website is used. This sets cookies, and data may be transferred to Google (including in the USA). Without consent nothing is loaded. You can change your choice at any time via “Cookie settings” at the end of every page. More in the',
			'ck_deny'        => 'Decline',
			'ck_accept'      => 'Accept',
			'nf_label'       => 'Error 404',
			'nf_title'       => 'This page does not exist.',
			'nf_text'        => 'It may have moved. The homepage leads to everything else.',
			'nf_button'      => 'To the homepage',
			'search_label'   => 'Search',
		),
	);
}

/** Texts the client can change in the Customizer (per language). */
function ara_editable_texts() {
	return array(
		'tagline'     => __( 'Zeile unter dem Logo', 'ar-ascendancy' ),
		'cta'         => __( 'Button in der Kopfzeile', 'ar-ascendancy' ),
		'footer_line' => __( 'Satz in der Fußzeile', 'ar-ascendancy' ),
		'city'        => __( 'Ort unter der E-Mail', 'ar-ascendancy' ),
		'copyright'   => __( 'Copyright-Zeile', 'ar-ascendancy' ),
		'nl_claim'    => __( 'Newsletter-Zeile auf der Blogseite', 'ar-ascendancy' ),
		'nl_optin'    => __( 'Hinweis unter dem Newsletter-Button', 'ar-ascendancy' ),
		'nl_ok'       => __( 'Newsletter: Meldung nach der Anmeldung', 'ar-ascendancy' ),
		'ck_text'     => __( 'Cookie-Banner: Text (nur mit Google Analytics)', 'ar-ascendancy' ),
	);
}

/** One fixed text in the current (or given) language; Customizer value first. */
function ara_t( $key, $lang = null ) {
	$lang  = $lang ? $lang : ara_lang();
	$texts = ara_texts();
	if ( array_key_exists( $key, ara_editable_texts() ) ) {
		$mod = get_theme_mod( "ara_text_{$key}_{$lang}", '' );
		if ( '' !== trim( (string) $mod ) ) {
			return $mod;
		}
	}
	return $texts[ $lang ][ $key ] ?? ( $texts['de'][ $key ] ?? $key );
}

/** Echo a text, escaped (texts that may hold a <br> are allowed it). */
function ara_e( $key ) {
	echo wp_kses( ara_t( $key ), array( 'br' => array() ) );
}

/**
 * Accessible name of the logo link: it starts with what is visible (wordmark and the line under it),
 * so speech control ("click A.R. Ascendancy …") and screen readers agree, then says where it goes.
 */
function ara_home_label() {
	$label = ara_t( 'home_label' );
	$brand = 'A.R. ASCENDANCY';
	$line  = trim( wp_strip_all_tags( ara_t( 'tagline' ) ) );
	if ( '' === $line || 0 !== strpos( $label, $brand ) || false !== stripos( $label, $line ) ) {
		return $label;
	}
	return $brand . ' ' . $line . substr( $label, strlen( $brand ) );
}
