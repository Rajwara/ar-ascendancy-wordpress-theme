<?php
/**
 * Theme supports, menus, scripts and styles.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'ar-ascendancy', ARA_DIR . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'custom-logo' );
		// WordPress's own block styles stay off: the design brings its own (assets/css/theme.css)
		remove_theme_support( 'core-block-patterns' );

		register_nav_menus(
			array(
				'primary' => __( 'Hauptmenü (Kopfzeile und Fußzeile)', 'ar-ascendancy' ),
				'legal'   => __( 'Rechtliches (Fußzeile)', 'ar-ascendancy' ),
			)
		);
	}
);

/** Front end: the design's stylesheet and the script for motion, menu, FAQ and newsletter. */
add_action(
	'wp_enqueue_scripts',
	function () {
		$css = ARA_DIR . '/assets/css/theme.css';
		// the minified copy (built by npm run build:js / tools/zip.sh), unless it is older than the source
		$src = ARA_DIR . '/assets/js/theme.js';
		$min = ARA_DIR . '/assets/js/theme.min.js';
		$js  = file_exists( $min ) && filemtime( $min ) >= filemtime( $src ) ? $min : $src;
		wp_enqueue_style( 'ara-theme', ARA_URI . '/assets/css/theme.css', array(), ARA_VERSION . '.' . ( file_exists( $css ) ? filemtime( $css ) : 0 ) );
		wp_add_inline_style( 'ara-theme', ara_brand_css() );
		wp_enqueue_script( 'ara-theme', ARA_URI . '/assets/js/' . basename( $js ), array(), ARA_VERSION . '.' . ( file_exists( $js ) ? filemtime( $js ) : 0 ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'ara-theme',
			'ARA',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'ara_newsletter' ),
				'lang'  => ara_lang(),
			)
		);
		// Classic-theme leftovers WordPress adds for every site; the design does not use them
		wp_dequeue_style( 'classic-theme-styles' );
	},
	20
);

/** Preload the fonts that are on screen first, so the headline does not change typeface while loading. */
add_action(
	'wp_head',
	function () {
		foreach ( array( 'Manrope.woff2', 'BodoniModa.woff2' ) as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( ARA_URI . '/assets/fonts/' . $font ) );
		}
		printf( '<meta name="theme-color" content="%s">' . "\n", esc_attr( ara_color( 'cream' ) ) );
	},
	2
);

/** Block editor: the same stylesheet inside the editor, so pages look there as they do on the site. */
add_action(
	'enqueue_block_assets',
	function () {
		if ( ! is_admin() ) {
			return;
		}
		wp_enqueue_style( 'ara-theme-editor', ARA_URI . '/assets/css/theme.css', array(), ARA_VERSION . '.' . filemtime( ARA_DIR . '/assets/css/theme.css' ) );
		wp_add_inline_style( 'ara-theme-editor', ara_brand_css() . "\n" . file_get_contents( ARA_DIR . '/assets/css/editor.css' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		// Blog posts: the article column, headings and lists as on the published post.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'post' === $screen->post_type ) {
			wp_add_inline_style( 'ara-theme-editor', file_get_contents( ARA_DIR . '/assets/css/editor-post.css' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}
);
add_action(
	'enqueue_block_editor_assets',
	function () {
		wp_enqueue_script(
			'ara-editor',
			ARA_URI . '/assets/js/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-hooks', 'wp-i18n', 'wp-block-editor', 'wp-components' ),
			ARA_VERSION . '.' . filemtime( ARA_DIR . '/assets/js/editor.js' ),
			true
		);
	}
);

/* Quieter head: emoji script and styles are not used by the design. */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
/* Lighter head: links no visitor or browser of this site uses (comments are off, no XML-RPC clients, no
   oEmbed of her pages elsewhere). The blog's RSS feed link and Rank Math's tags stay. */
add_filter( 'feed_links_show_comments_feed', '__return_false' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );
remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
add_filter(
	'wp_resource_hints',
	function ( $urls, $type ) {
		if ( 'dns-prefetch' !== $type ) {
			return $urls;
		}
		$own = wp_parse_url( home_url(), PHP_URL_HOST );
		return array_values(
			array_filter(
				$urls,
				function ( $u ) use ( $own ) {
					$host = wp_parse_url( is_array( $u ) ? ( $u['href'] ?? '' ) : $u, PHP_URL_HOST );
					return $host && $host !== $own; // a dns-prefetch for the site's own host does nothing
				}
			)
		);
	},
	10,
	2
);

/**
 * Block presets on the front end: only what the editor can actually apply. WordPress prints its default
 * palette (vivid-cyan-blue, pale-pink, …) and gradients on every page even though theme.json switches them
 * off in the editor; dropping them saves about half of this inline style. Brand colours, font sizes,
 * font families, spacing and shadows stay.
 */
function ara_lean_presets( $css ) {
	$defaults = 'black|cyan-bluish-gray|white|pale-pink|vivid-red|luminous-vivid-orange|luminous-vivid-amber|light-green-cyan|vivid-green-cyan|pale-cyan-blue|vivid-cyan-blue|vivid-purple';
	$css      = preg_replace( '/--wp--preset--gradient--[a-z0-9-]+:[^;}]+;?/', '', $css );
	$css      = preg_replace( '/--wp--preset--color--(?:' . $defaults . '):[^;}]+;?/', '', $css );
	$css      = preg_replace( '/\.has-[a-z0-9-]+-gradient-background\{[^}]*\}/', '', $css );
	$css      = preg_replace( '/\.has-(?:' . $defaults . ')-(?:color|background-color|border-color)\{[^}]*\}/', '', $css );
	return $css;
}

/** Body classes the CSS relies on for pages built from the design. */
add_filter(
	'body_class',
	function ( $classes ) {
		$classes[] = 'ara-lang-' . ara_lang();
		return $classes;
	}
);

/** The page excerpt length for the blog cards (two to three lines). */
add_filter(
	'excerpt_length',
	function () {
		return 32;
	}
);
add_filter(
	'excerpt_more',
	function () {
		return ' …';
	}
);

/* The client's typography stays as she wrote it: WordPress would turn " - " into "–" and quotes into curly ones. */
add_filter( 'run_wptexturize', '__return_false' );

/**
 * Front end: the render filter in inc/blocks.php rebuilds the design markup
 * without wp-block-* classes, so WordPress' block CSS has nothing to style.
 * Its unlayered rules (e.g. `:where(figure){margin:0 0 1em}`) would otherwise
 * beat the theme's layered Tailwind CSS. Only the preset classes from global
 * styles (has-*-color, has-*-font-size …) are kept, so colours picked in the
 * editor still work.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_admin() ) {
			return;
		}
		global $wp_styles;
		foreach ( (array) $wp_styles->queue as $handle ) {
			if ( 'wp-block-library' === $handle || 'wp-block-library-theme' === $handle || 'classic-theme-styles' === $handle || 0 === strpos( $handle, 'wp-block-' ) ) {
				wp_dequeue_style( $handle );
			}
		}
		wp_dequeue_style( 'global-styles' );
		if ( function_exists( 'wp_get_global_stylesheet' ) ) {
			wp_register_style( 'ara-presets', false, array(), ARA_VERSION );
			wp_enqueue_style( 'ara-presets' );
			wp_add_inline_style( 'ara-presets', ara_lean_presets( wp_get_global_stylesheet( array( 'variables', 'presets' ) ) ) );
		}
	},
	100
);
// Per-block core styles are attached while blocks render; stop them there too.
add_filter( 'should_load_separate_core_block_assets', '__return_true' );
add_action(
	'wp_footer',
	function () {
		global $wp_styles;
		foreach ( (array) $wp_styles->queue as $handle ) {
			if ( 0 === strpos( $handle, 'wp-block-' ) || 'global-styles' === $handle ) {
				wp_dequeue_style( $handle );
			}
		}
	},
	1
);

/*
 * Design photos: how wide each one is really shown (content/image-sizes.json, measured from the layout),
 * so the browser loads the smallest sharp file from srcset instead of one as wide as the screen.
 * Photos uploaded later keep WordPress's own value.
 */
add_filter(
	'wp_calculate_image_sizes',
	function ( $sizes, $size, $src, $meta, $attachment_id ) {
		static $map = null;
		if ( null === $map ) {
			$file = ARA_DIR . '/content/image-sizes.json';
			$map  = is_readable( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		if ( ! $attachment_id || ! $map ) {
			return $sizes;
		}
		$key = preg_replace( '/#.*$/', '', (string) get_post_meta( $attachment_id, '_ara_source', true ) );
		return $key && isset( $map[ $key ] ) ? $map[ $key ] : $sizes;
	},
	10,
	5
);

/*
 * Favicon / app icon: the brand icon in assets/images (gold monogram on brown) whenever no Site Icon of her own
 * is set under Customize → Site Identity. WordPress then prints the tab icon, the Apple touch icon and the
 * Android icon itself, and answers /favicon.ico with it. An icon she chooses in the Customizer replaces it.
 * The browser tab icons (32 and 192 px) carry a thin gold edge: Safari in dark mode puts a white frame behind
 * tab icons it finds too dark for its tab bar, and the edge keeps the icon apart from the bar without it.
 * The Apple touch icon (180) and the larger sizes stay the plain brown tile.
 */
add_filter(
	'get_site_icon_url',
	function ( $url, $size ) {
		// a Site Icon she chose herself wins; the brand icon A.R. Setup imported (or none) gets the theme files
		$id = (int) get_option( 'site_icon' );
		if ( $id && wp_attachment_is_image( $id ) && 'site-icon.png' !== get_post_meta( $id, '_ara_source', true ) ) {
			return $url;
		}
		$file = 32 >= $size ? 'site-icon-rim-32.png' : ( 180 === (int) $size ? 'site-icon-180.png' : ( 192 >= $size ? 'site-icon-rim-192.png' : 'site-icon.png' ) );
		return ARA_URI . '/assets/images/' . $file . '?v=' . ARA_VERSION;
	},
	10,
	2
);

/*
 * No cookies for visitors: Polylang stores the language in a cookie (pll_language, one year). The site takes
 * the language from the address (/en/ for English) and does not detect the browser language, so the cookie
 * is not needed, and the privacy policy can say the site sets no cookies for visitors.
 */
add_action(
	'wp',
	function () {
		if ( function_exists( 'PLL' ) && isset( PLL()->choose_lang ) && is_object( PLL()->choose_lang ) ) {
			remove_action( 'wp', array( PLL()->choose_lang, 'maybe_setcookie' ), 7 );
		}
	},
	1
);

/*
 * No comments or pingbacks: the design has no comment section, and WordPress would otherwise still accept
 * comments sent directly (with name, e-mail and IP address) that the privacy policy does not cover.
 */
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );
add_filter( 'comments_array', '__return_empty_array', 20 );
add_filter(
	'xmlrpc_methods',
	function ( $methods ) {
		unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
		return $methods;
	}
);
add_filter(
	'wp_headers',
	function ( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}
);
