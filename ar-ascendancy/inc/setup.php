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
		$js  = ARA_DIR . '/assets/js/theme.js';
		wp_enqueue_style( 'ara-theme', ARA_URI . '/assets/css/theme.css', array(), ARA_VERSION . '.' . ( file_exists( $css ) ? filemtime( $css ) : 0 ) );
		wp_add_inline_style( 'ara-theme', ara_brand_css() );
		wp_enqueue_script( 'ara-theme', ARA_URI . '/assets/js/theme.js', array(), ARA_VERSION . '.' . ( file_exists( $js ) ? filemtime( $js ) : 0 ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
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
		foreach ( array( 'Manrope.ttf', 'BodoniModa.ttf' ) as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/ttf" crossorigin>' . "\n", esc_url( ARA_URI . '/assets/fonts/' . $font ) );
		}
		if ( ! has_site_icon() ) {
			printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( ARA_URI . '/assets/images/logo/monogram.svg' ) );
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
			wp_add_inline_style( 'ara-presets', wp_get_global_stylesheet( array( 'variables', 'presets' ) ) );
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
