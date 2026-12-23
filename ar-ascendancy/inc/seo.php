<?php
/**
 * On-page SEO with Rank Math (titles and descriptions per page come from A.R. Setup).
 *
 * - A.R. Setup configures Rank Math once: brand as organisation with logo and LinkedIn, a branded share
 *   picture per language, no author labels in link previews,
 *   no author archive (it would show the WordPress login name).
 * - Articles name Alina Rogall as author in Google's structured data, whoever's account published them.
 * - Normal pages (start, 1:1, about, legal) keep their web page data but are not marked up as articles.
 *
 * @package ar-ascendancy
 */

defined( 'ABSPATH' ) || exit;

/** Bump to apply changed defaults once more on the next A.R. Setup. */
const ARA_SEO_VERSION = 1;

/** The person behind the brand (author of the articles in structured data). */
function ara_seo_person() {
	return apply_filters(
		'ara_seo_person',
		array(
			'name'     => 'Alina Rogall',
			'jobTitle' => 'Founder and CEO of A.R. ASCENDANCY',
		)
	);
}

function ara_rank_math_active() {
	return class_exists( 'RankMath' ) && false !== get_option( 'rank-math-options-titles' );
}

/**
 * Called by A.R. Setup. Imports the share pictures and the logo, and sets Rank Math's site-wide options
 * once (per ARA_SEO_VERSION), so later changes in Rank Math made by hand stay.
 */
function ara_seo_setup() {
	if ( ! function_exists( 'ara_import_media' ) ) {
		return array();
	}
	$imgs = array();
	foreach ( array( 'share-de.jpg', 'share-en.jpg', 'logo/lockup-original@2x.png' ) as $file ) {
		$id = ara_import_media( ARA_DIR . '/assets/images/' . $file, basename( $file ) );
		if ( ! is_wp_error( $id ) ) {
			$imgs[ basename( $file ) ] = (int) $id;
		}
	}
	update_option(
		'ara_share_images',
		array(
			'de' => $imgs['share-de.jpg'] ?? 0,
			'en' => $imgs['share-en.jpg'] ?? 0,
		)
	);
	if ( ! empty( $imgs['share-de.jpg'] ) ) {
		update_post_meta( $imgs['share-de.jpg'], '_wp_attachment_image_alt', 'A.R. ASCENDANCY – Alina Rogall, Führungskräfte Coaching' );
	}
	if ( ! empty( $imgs['share-en.jpg'] ) ) {
		update_post_meta( $imgs['share-en.jpg'], '_wp_attachment_image_alt', 'A.R. ASCENDANCY – Alina Rogall, Executive Coaching' );
	}

	if ( ! ara_rank_math_active() ) {
		return array( 'Rank Math ist nicht aktiv (oder noch nicht eingerichtet): SEO-Grundeinstellungen werden beim nächsten Setup gesetzt.' );
	}
	if ( (int) get_option( 'ara_seo_version' ) >= ARA_SEO_VERSION ) {
		return array();
	}
	$o    = (array) get_option( 'rank-math-options-titles', array() );
	$logo = $imgs['lockup-original@2x.png'] ?? 0;
	$de   = $imgs['share-de.jpg'] ?? 0;
	$set  = array(
		'title_separator'                => '|',
		'knowledgegraph_type'            => 'company',
		'knowledgegraph_name'            => 'A.R. ASCENDANCY',
		'website_name'                   => 'A.R. ASCENDANCY',
		'social_additional_profiles'     => function_exists( 'ara_link' ) ? ara_link( 'linkedin' ) : '',
		'disable_author_archives'        => 'on',
		'pt_page_slack_enhanced_sharing' => 'off',
		'pt_post_slack_enhanced_sharing' => 'off',
	);
	if ( $logo ) {
		$set['knowledgegraph_logo']    = wp_get_attachment_url( $logo );
		$set['knowledgegraph_logo_id'] = $logo;
	}
	if ( $de ) {
		$set['open_graph_image']    = wp_get_attachment_url( $de );
		$set['open_graph_image_id'] = $de;
	}
	update_option( 'rank-math-options-titles', array_merge( $o, $set ) );
	update_option( 'ara_seo_version', ARA_SEO_VERSION );
	if ( function_exists( 'flush_rewrite_rules' ) ) {
		flush_rewrite_rules( false ); // the author archive is gone
	}
	return array( 'SEO-Grundeinstellungen in Rank Math gesetzt (Marke, Logo, Vorschaubild für LinkedIn/WhatsApp).' );
}

/* Each language shares its own picture (Rank Math has one default picture for the whole site). Works in both
   directions, so it does not matter which of the two ends up stored (a plugin that saves its settings on an
   English page stores the English one). A different picture Alina chooses herself is left alone. */
add_filter(
	'option_rank-math-options-titles',
	function ( $o ) {
		if ( is_admin() || ! is_array( $o ) || ! function_exists( 'ara_lang' ) || empty( $o['open_graph_image_id'] ) ) {
			return $o;
		}
		$imgs = (array) get_option( 'ara_share_images', array() );
		$de   = (int) ( $imgs['de'] ?? 0 );
		$en   = (int) ( $imgs['en'] ?? 0 );
		$now  = (int) $o['open_graph_image_id'];
		$want = 'en' === ara_lang() ? $en : $de;
		if ( $de && $en && $now !== $want && in_array( $now, array( $de, $en ), true ) ) {
			$o['open_graph_image']    = wp_get_attachment_url( $want );
			$o['open_graph_image_id'] = $want;
		}
		return $o;
	}
);

/*
 * Structured data: the author of articles is Alina Rogall (with her About page and LinkedIn),
 * not the WordPress account that clicked "Publish" (its login name would be shown otherwise).
 */
add_filter(
	'rank_math/json_ld',
	function ( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}
		/* pages are no articles: keep WebSite, organisation and WebPage, drop the article and its author */
		if ( is_page() ) {
			foreach ( $data as $key => $entity ) {
				$type = is_array( $entity ) && isset( $entity['@type'] ) ? $entity['@type'] : '';
				if ( in_array( $type, array( 'Article', 'BlogPosting', 'NewsArticle', 'Person' ), true ) ) {
					unset( $data[ $key ] );
				}
			}
			return $data;
		}
		$p     = ara_seo_person();
		$about = function_exists( 'ara_page_url' ) ? ara_page_url( 'about' ) : home_url( '/' );
		$id    = home_url( '/#alina-rogall' );
		$old   = array();
		foreach ( $data as $key => $entity ) {
			if ( is_array( $entity ) && isset( $entity['@type'] ) && 'Person' === $entity['@type'] ) {
				if ( isset( $entity['@id'] ) ) {
					$old[] = $entity['@id'];
				}
				$person = array(
					'@type'    => 'Person',
					'@id'      => $id,
					'name'     => $p['name'],
					'jobTitle' => $p['jobTitle'],
					'url'      => $about ? $about : home_url( '/' ),
				);
				$li = function_exists( 'ara_link' ) ? ara_link( 'linkedin' ) : '';
				if ( $li ) {
					$person['sameAs'] = array( $li );
				}
				if ( isset( $entity['inLanguage'] ) ) {
					$person['inLanguage'] = $entity['inLanguage'];
				}
				$data[ $key ] = $person;
			}
		}
		if ( $old ) {
			foreach ( $data as $key => $entity ) {
				if ( is_array( $entity ) && isset( $entity['author']['@id'] ) && in_array( $entity['author']['@id'], $old, true ) ) {
					$data[ $key ]['author'] = array(
						'@id'  => $id,
						'name' => $p['name'],
					);
				}
			}
		}
		return $data;
	},
	99
);

/*
 * Google Search Console verification file, without uploading anything: the site answers
 * /googleae0531594a06921d.html with the line Google expects, also while the Coming Soon page is on.
 * Only this one file name: any other name stays a normal 404, so no one else can verify the site.
 * Remove the name only if the property is verified another way (DNS) and Google no longer needs it.
 */
add_action(
	'init',
	function () {
		$files = array( 'googleae0531594a06921d.html' );
		$path  = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
		$base  = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$name  = ltrim( substr( $path, strlen( rtrim( $base, '/' ) ) ), '/' );
		if ( in_array( $name, $files, true ) ) {
			status_header( 200 );
			header( 'Content-Type: text/html; charset=utf-8' );
			header( 'Cache-Control: no-cache' );
			echo 'google-site-verification: ' . esc_html( $name );
			exit;
		}
	},
	0
);
