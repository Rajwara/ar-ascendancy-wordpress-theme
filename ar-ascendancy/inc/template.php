<?php
/**
 * Small pieces the templates share: arrow, pages of the site, menus and the DE | EN switch.
 */

defined( 'ABSPATH' ) || exit;

/** The fine arrow used in buttons and text links. */
function ara_arrow() {
	return '<svg class="" width="18" height="10" viewBox="0 0 18 10" fill="none" aria-hidden="true"><path d="M0 5h16M12 1l4 4-4 4" stroke="currentColor" stroke-width="1"></path></svg>';
}

/**
 * The site's pages, as created by the importer: home, offers, about, blog, legal, privacy.
 * Returns the page in the current language (Polylang translation), or 0.
 */
function ara_page_id( $base, $lang = null ) {
	$lang  = $lang ? $lang : ara_lang();
	$pages = get_option( 'ara_pages', array() );
	$id    = (int) ( $pages[ "{$base}-{$lang}" ] ?? 0 );
	if ( ! $id && ! empty( $pages[ "{$base}-de" ] ) && function_exists( 'pll_get_post' ) ) {
		$id = (int) pll_get_post( (int) $pages[ "{$base}-de" ], $lang );
	}
	if ( ! $id ) {
		if ( 'home' === $base ) {
			$id = (int) get_option( 'page_on_front' );
		} elseif ( 'blog' === $base ) {
			$id = (int) get_option( 'page_for_posts' );
		} elseif ( 'privacy' === $base ) {
			$id = (int) get_option( 'wp_page_for_privacy_policy' );
		}
		if ( $id && function_exists( 'pll_get_post' ) ) {
			$id = (int) ( pll_get_post( $id, $lang ) ?: $id );
		}
	}
	return $id && 'publish' === get_post_status( $id ) ? $id : 0;
}

function ara_page_url( $base, $lang = null ) {
	$lang = $lang ? $lang : ara_lang();
	$id   = ara_page_id( $base, $lang );
	if ( $id ) {
		return get_permalink( $id );
	}
	if ( 'home' === $base ) {
		return function_exists( 'pll_home_url' ) ? pll_home_url( $lang ) : home_url( '/' );
	}
	return '';
}

/**
 * Items of a menu location as plain arrays: label, url, title, current.
 * Without a menu assigned (fresh install), the design's menu is built from the site's pages.
 */
function ara_menu_items( $location ) {
	$items     = array();
	$locations = get_nav_menu_locations();
	$queried   = get_queried_object_id();
	$blog      = ara_page_id( 'blog' );
	$front     = ara_page_id( 'home' );

	if ( ! empty( $locations[ $location ] ) ) {
		foreach ( (array) wp_get_nav_menu_items( $locations[ $location ] ) as $it ) {
			if ( (int) $it->menu_item_parent ) {
				continue;
			}
			$url     = $it->url;
			$current = false;
			if ( false === strpos( $url, '#' ) && 'post_type' === $it->type ) {
				$oid     = (int) $it->object_id;
				$current = ( $oid === $queried && $oid !== $front ) || ( $oid === $blog && ( is_home() || is_singular( 'post' ) ) );
			}
			$items[] = array(
				'label'   => $it->title,
				'url'     => $url,
				'title'   => $it->attr_title,
				'current' => $current,
				'target'  => $it->target,
			);
		}
		return $items;
	}
	return ara_default_menu( $location );
}

/** The design's menus (lib/nav.ts), used until menus are set up. */
function ara_default_menu( $location ) {
	$en = 'en' === ara_lang();
	if ( 'legal' === $location ) {
		return array(
			array( 'label' => $en ? 'Legal notice' : 'Impressum', 'url' => ara_page_url( 'legal' ), 'title' => '', 'current' => false, 'target' => '' ),
			array( 'label' => $en ? 'Privacy policy' : 'Datenschutzerklärung', 'url' => ara_page_url( 'privacy' ), 'title' => '', 'current' => false, 'target' => '' ),
		);
	}
	$home = ara_page_url( 'home' );
	$rows = array(
		array( $en ? 'Home' : 'Start', $home, $en ? '' : 'Startseite', '' ),
		array( '1:1', ara_page_url( 'offers' ), $en ? '1:1 – offers' : '1:1 – Angebotsseite', 'offers' ),
		array( 'About', ara_page_url( 'about' ), '', 'about' ),
		array( 'Speaking', untrailingslashit( $home ) . ( $en ? '#speaking' : '/#speaking' ), '', '' ),
		array( 'Blog', ara_page_url( 'blog' ), '', 'blog' ),
		array( $en ? 'Contact' : 'Kontakt', '#kontakt', '', '' ),
	);
	$items = array();
	foreach ( $rows as $r ) {
		$id      = $r[3] ? ara_page_id( $r[3] ) : 0;
		$current = $id && ( get_queried_object_id() === $id || ( 'blog' === $r[3] && ( is_home() || is_singular( 'post' ) ) ) );
		$items[] = array( 'label' => $r[0], 'url' => $r[1] ? $r[1] : '#', 'title' => $r[2], 'current' => $current, 'target' => '' );
	}
	return $items;
}

/** DE | EN — the current language as plain text, the other one links to the same page in that language. */
function ara_lang_switch( $class ) {
	$cur   = ara_lang();
	$links = array(
		'de' => ara_page_url( 'home', 'de' ),
		'en' => ara_page_url( 'home', 'en' ),
	);
	if ( function_exists( 'pll_the_languages' ) ) {
		$raw = pll_the_languages(
			array(
				'raw'                    => 1,
				'hide_if_no_translation' => 0,
				'hide_current'           => 0,
			)
		);
		foreach ( (array) $raw as $l ) {
			if ( isset( $links[ $l['slug'] ] ) && ! empty( $l['url'] ) ) {
				$links[ $l['slug'] ] = $l['url'];
			}
		}
	}
	$out = '<span class="' . esc_attr( $class ) . '" aria-label="' . esc_attr( ara_t( 'lang' ) ) . '">';
	foreach ( array( 'de', 'en' ) as $i => $l ) {
		if ( $i ) {
			$out .= '<span class="h-3 w-px bg-gold-line"></span>';
		}
		if ( $l === $cur ) {
			$out .= '<span class="text-brown" aria-current="true">' . strtoupper( $l ) . '</span>';
		} else {
			$out .= sprintf(
				'<a hreflang="%1$s" title="%2$s" class="ara-lang-link transition-colors duration-300 hover:text-burgundy" href="%3$s">%4$s</a>',
				$l,
				esc_attr( ara_t( 'de' === $l ? 'to_de' : 'to_en' ) ),
				esc_url( $links[ $l ] ? $links[ $l ] : home_url( '/' ) ),
				strtoupper( $l )
			);
		}
	}
	return $out . '</span>';
}

/** Reading time in minutes (about 200 words a minute, as in the design: 714 words → 4 min). */
function ara_reading_minutes( $post = null ) {
	$words = str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $post ) ), 0, 'äöüÄÖÜß' );
	return max( 1, (int) ceil( $words / 200 ) );
}

/** The main element of a page built from the design keeps the design's classes (stored by the importer). */
function ara_main_class( $default = 'sub' ) {
	if ( is_singular() ) {
		$c = get_post_meta( get_queried_object_id(), '_ara_main_class', true );
		if ( null !== $c && '' !== $c ) {
			return 'none' === $c ? '' : $c;
		}
	}
	return $default;
}

/** A page built from the design's sections (edge to edge, no title): imported pages and the "Design" template. */
function ara_is_design_page( $id = null ) {
	$id = $id ? $id : get_queried_object_id();
	return '' !== (string) get_post_meta( $id, '_ara_main_class', true ) || 'page-templates/design.php' === get_page_template_slug( $id );
}

/**
 * Post date in the page language ("10. Dezember 2026" / "10 December 2026"),
 * independent of installed WordPress language packs.
 */
function ara_post_date( $post = null ) {
	$ts = get_post_timestamp( $post );
	if ( ! $ts ) {
		return '';
	}
	$m = (int) wp_date( 'n', $ts ) - 1;
	$d = wp_date( 'j', $ts );
	$y = wp_date( 'Y', $ts );
	if ( 'en' === ara_lang() ) {
		$months = array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' );
		return $d . ' ' . $months[ $m ] . ' ' . $y;
	}
	$months = array( 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );
	return $d . '. ' . $months[ $m ] . ' ' . $y;
}
