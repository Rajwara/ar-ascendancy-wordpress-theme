<?php
/**
 * Appearance → A.R. Setup (and `wp ara setup` for WP-CLI).
 *
 * One click sets up the whole site from the design:
 *  1. languages German (default, no /de/ in the address) and English (/en/) in Polylang
 *  2. the 16 photographs into the media library
 *  3. all pages in both languages, linked as translations: Start/Home, 1:1, About, Blog, Impressum, Datenschutz
 *  4. the first blog article in both languages, with featured picture and Rank Math SEO title and description
 *  5. front page, blog page, privacy page, permalinks (/blog/article-name/)
 *  6. the menus (main menu and legal links) for both languages
 *
 * Running it again only adds what is missing; pages that already exist are left as the client edited them,
 * unless "overwrite" is ticked.
 */

defined( 'ABSPATH' ) || exit;

/** Slugs and titles of the pages (Polylang free needs a different address per language). */
function ara_import_pages() {
	return array(
		'home-de'    => array( 'Start', 'start' ),
		'offers-de'  => array( '1:1 Angebot', 'angebot' ),
		'about-de'   => array( 'About', 'about' ),
		'blog-de'    => array( 'Blog', 'blog' ),
		'legal-de'   => array( 'Impressum', 'impressum' ),
		'privacy-de' => array( 'Datenschutzerklärung', 'datenschutz' ),
		'home-en'    => array( 'Home', 'home' ),
		'offers-en'  => array( '1:1 Offers', 'offers' ),
		'about-en'   => array( 'About', 'about-me' ),
		'blog-en'    => array( 'Blog', 'articles' ),
		'legal-en'   => array( 'Legal notice', 'legal-notice' ),
		'privacy-en' => array( 'Privacy policy', 'privacy-policy' ),
	);
}

function ara_import_posts() {
	return array(
		'post-de' => 'nach-dem-urlaub-wieder-erschoepft',
		'post-en' => 'why-rest-is-not-enough',
		'post2-de' => 'berufliche-veraenderung-zwischen-zwei-realitaeten',
		'post2-en' => 'career-transition-between-two-realities',
	);
}

/** Run the setup. Returns a list of log lines. */
function ara_run_import( $overwrite = false ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	/* Shared hosting stops long requests (often after 30-60 s) and shows a white page. Ask for more time,
	   keep going if the browser gives up, and import the photos in portions (see the time budget below). */
	ignore_user_abort( true );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	wp_raise_memory_limit( 'image' );
	$started = microtime( true );

	$log      = array();
	$dir      = ARA_DIR . '/content';
	$manifest = json_decode( file_get_contents( $dir . '/manifest.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$pll      = function_exists( 'pll_set_post_language' ) && function_exists( 'PLL' );

	/* 1 · languages */
	if ( $pll ) {
		$log = array_merge( $log, ara_import_languages() );
	} else {
		$log[] = 'Polylang ist nicht aktiv: die Seiten werden angelegt, aber nicht als Übersetzungen verknüpft. Polylang installieren und A.R. Setup erneut ausführen.';
	}

	/* 2 · pictures */
	$media = array();
	$missing = 0;
	foreach ( $manifest['images'] as $rel ) {
		$name = basename( $rel );
		/* new photos take a few seconds each (WordPress makes all sizes): after 20 s stop and ask for another
		   run, which skips the photos already in the library. Pages are only written once all photos exist. */
		if ( microtime( true ) - $started > (float) apply_filters( 'ara_import_budget', 20 ) && ! ara_media_exists( $name ) ) {
			++$missing;
			continue;
		}
		$id = ara_import_media( $dir . '/media/' . $name, $name );
		if ( is_wp_error( $id ) ) {
			$log[] = "Bild {$name}: " . $id->get_error_message();
			continue;
		}
		$media[ $name ] = (int) $id;
	}
	$log[] = count( $media ) . ' Bilder in der Mediathek.';
	if ( $missing ) {
		$log[] = "Noch {$missing} Bilder offen: der Server braucht für neue Bilder etwas Zeit. Bitte „Setup ausführen“ noch einmal klicken (so oft, bis diese Meldung nicht mehr erscheint).";
		return $log;
	}
	$log   = array_merge( $log, ara_import_site_icon() );
	$log   = array_merge( $log, ara_seo_setup() );

	/* 3 · pages and posts: create (empty) first, so every link can point to its real address */
	$ids     = get_option( 'ara_pages', array() );
	$created = array();
	foreach ( ara_import_pages() as $key => $p ) {
		$id = ara_import_find( $key, 'page' );
		if ( ! $id ) {
			// WordPress's own unused draft "Privacy Policy" would otherwise take the address
			$taken = get_page_by_path( $p[1], OBJECT, 'page' );
			if ( $taken && 'draft' === $taken->post_status && ! get_post_meta( $taken->ID, '_ara_key', true ) ) {
				wp_delete_post( $taken->ID, true );
			}
			$id = wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => $p[0],
					'post_name'   => $p[1],
				)
			);
			update_post_meta( $id, '_ara_key', $key );
			$created[ $key ] = true;
		}
		$ids[ $key ] = (int) $id;
		if ( $pll ) {
			pll_set_post_language( $id, substr( $key, -2 ) );
		}
	}
	foreach ( ara_import_posts() as $key => $slug ) {
		// an article on hold (not yet approved) is neither created nor changed
		if ( ! empty( $manifest['posts'][ $key ]['hold'] ) ) {
			continue;
		}
		$id = ara_import_find( $key, 'post' );
		if ( ! $id ) {
			// an article with a publishing time still ahead is scheduled: WordPress publishes it then by itself
			$when = $manifest['posts'][ $key ]['publish'] ?? '';
			$ts   = $when ? strtotime( $when . ' ' . wp_timezone_string() ) : 0;
			$args = array(
				'post_type'   => 'post',
				'post_status' => $ts && $ts > time() ? 'future' : 'publish',
				'post_title'  => $manifest['posts'][ $key ]['title'],
				'post_name'   => $slug,
			);
			if ( $when ) {
				$args['post_date']     = $when;
				$args['post_date_gmt'] = get_gmt_from_date( $when );
			}
			$id = wp_insert_post( $args );
			update_post_meta( $id, '_ara_key', $key );
			$created[ $key ] = true;
		}
		$ids[ $key ] = (int) $id;
		if ( $pll ) {
			pll_set_post_language( $id, substr( $key, -2 ) );
		}
	}
	update_option( 'ara_pages', $ids );

	if ( $pll ) {
		foreach ( array( 'home', 'offers', 'about', 'blog', 'legal', 'privacy', 'post', 'post2' ) as $base ) {
			if ( empty( $ids[ "{$base}-de" ] ) || empty( $ids[ "{$base}-en" ] ) ) {
				continue;
			}
			pll_save_post_translations(
				array(
					'de' => $ids[ "{$base}-de" ],
					'en' => $ids[ "{$base}-en" ],
				)
			);
		}
	}

	/* 4 · reading settings and permalinks (before the links are written) */
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $ids['home-de'] );
	update_option( 'page_for_posts', $ids['blog-de'] );
	update_option( 'wp_page_for_privacy_policy', $ids['privacy-de'] );
	if ( '/blog/%postname%/' !== get_option( 'permalink_structure' ) ) {
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/blog/%postname%/' );
	}
	flush_rewrite_rules( false );

	/* 5 · content */
	$resolve = function ( $html ) use ( $media, $ids ) {
		$html = preg_replace_callback(
			'/\{\{imgid:([^}]+)\}\}/',
			function ( $m ) use ( $media ) {
				return (string) ( $media[ basename( $m[1] ) ] ?? 0 );
			},
			$html
		);
		$html = preg_replace_callback(
			'/\{\{img:([^}]+)\}\}/',
			function ( $m ) use ( $media ) {
				$id = $media[ basename( $m[1] ) ] ?? 0;
				return $id ? wp_get_attachment_url( $id ) : '';
			},
			$html
		);
		return preg_replace_callback(
			'/\{\{url:([a-z]+-(?:de|en))\}\}/',
			function ( $m ) use ( $ids ) {
				$id = $ids[ $m[1] ] ?? 0;
				if ( ! $id ) {
					return '#';
				}
				// front pages: the language's home address
				if ( 0 === strpos( $m[1], 'home-' ) ) {
					return function_exists( 'pll_home_url' ) ? pll_home_url( substr( $m[1], -2 ) ) : home_url( '/' );
				}
				return get_permalink( $id );
			},
			$html
		);
	};

	foreach ( $manifest['pages'] as $key => $info ) {
		$id = $ids[ $key ];
		if ( ! $overwrite && empty( $created[ $key ] ) ) {
			continue;
		}
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => wp_slash( $resolve( file_get_contents( "{$dir}/{$key}.html" ) ) ), // phpcs:ignore
			)
		);
		update_post_meta( $id, '_ara_main_class', '' === $info['mainClass'] ? 'none' : $info['mainClass'] );
		update_post_meta( $id, 'rank_math_title', $info['title'] );
		update_post_meta( $id, 'rank_math_description', $info['description'] );
	}
	foreach ( $manifest['blogs'] as $key => $info ) {
		update_post_meta( $ids[ $key ], 'rank_math_title', $info['title'] );
		update_post_meta( $ids[ $key ], 'rank_math_description', $info['description'] );
	}
	foreach ( $manifest['posts'] as $key => $info ) {
		if ( ! empty( $info['hold'] ) ) {
			continue;
		}
		$id = $ids[ $key ];
		if ( ! $overwrite && empty( $created[ $key ] ) ) {
			continue;
		}
		wp_update_post(
			array(
				'ID'           => $id,
				'post_title'   => $info['title'],
				'post_content' => wp_slash( $resolve( file_get_contents( "{$dir}/{$key}.html" ) ) ), // phpcs:ignore
				'post_excerpt' => $info['excerpt'] ?? '',
			)
		);
		// each language gets its own copy of the article picture, so each keeps its own alt text
		// (an article whose picture is not there yet keeps the one set in WordPress, or none)
		$img = empty( $info['image'] ) || ! file_exists( $dir . '/media/' . $info['image'] ) ? 0 : ( 'de' === $info['lang'] ? ( $media[ $info['image'] ] ?? 0 ) : ara_import_media( $dir . '/media/' . $info['image'], $info['image'] . '#' . $info['lang'] ) );
		if ( $img ) {
			set_post_thumbnail( $id, $img );
			update_post_meta( $img, '_wp_attachment_image_alt', $info['alt'] );
		}
		update_post_meta( $id, 'rank_math_title', $info['seoTitle'] );
		update_post_meta( $id, 'rank_math_description', $info['description'] );
		if ( ! empty( $info['focus'] ) ) {
			update_post_meta( $id, 'rank_math_focus_keyword', $info['focus'] );
		}
	}
	// alt texts of the pictures as the design has them
	foreach ( $manifest['alts'] ?? array() as $name => $alt ) {
		if ( ! empty( $media[ $name ] ) && ! get_post_meta( $media[ $name ], '_wp_attachment_image_alt', true ) ) {
			update_post_meta( $media[ $name ], '_wp_attachment_image_alt', $alt );
		}
	}
	$log[] = count( $created ) . ' Seiten/Beiträge neu angelegt' . ( $overwrite ? ', alle Inhalte aus dem Design neu geschrieben.' : '.' );

	/* 6 · menus */
	$log = array_merge( $log, ara_import_menus( $ids, $pll ) );

	// Hello-World and Sample Page from the WordPress installation are not part of the site
	foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page', 'beispiel-seite' => 'page', 'hallo-welt' => 'post' ) as $slug => $type ) {
		$p = get_page_by_path( $slug, OBJECT, $type );
		if ( $p && ! get_post_meta( $p->ID, '_ara_key', true ) && 'publish' === $p->post_status ) {
			wp_trash_post( $p->ID );
			$log[] = "Beispielinhalt „{$p->post_title}“ in den Papierkorb gelegt.";
		}
	}

	update_option( 'ara_setup_done', ARA_VERSION );
	if ( $pll && method_exists( PLL()->model, 'clean_languages_cache' ) ) {
		PLL()->model->clean_languages_cache();
	}
	flush_rewrite_rules( false );
	// Polylang adds its language rules on the next request: refresh the rules once more then
	update_option( 'ara_flush_rewrite', 1 );
	$log   = array_merge( $log, ara_webp_backfill() );
	$log[] = 'Fertig.';
	return $log;
}

/** One picture into the media library (once: found again by its source key). */
/** Whether a design photo is already in the Media Library (imported by an earlier run). */
function ara_media_exists( $key ) {
	return (bool) get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => '_ara_source', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'lang'           => '',
		)
	);
}

function ara_import_media( $file, $key ) {
	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => '_ara_source', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'lang'           => '',
		)
	);
	if ( $existing ) {
		$id = (int) $existing[0];
		ara_refresh_media( $id, $file );
		return $id;
	}
	$name = basename( $file );
	$tmp  = wp_tempnam( $name );
	copy( $file, $tmp );
	$id = media_handle_sideload(
		array(
			'name'     => $name,
			'tmp_name' => $tmp,
		),
		0,
		ucwords( str_replace( '-', ' ', preg_replace( '/\.\w+$/', '', $name ) ) )
	);
	if ( ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_ara_source', $key );
		update_post_meta( $id, '_ara_hash', md5_file( $file ) );
	}
	return $id;
}

/**
 * A design photo that was imported before but has changed in the theme (a new crop or edit):
 * the attachment keeps its ID and address, only the picture and its sizes are replaced, so every
 * page that shows it gets the new one. Photos the client replaced in the Media Library herself are
 * different attachments and are not touched.
 */
function ara_refresh_media( $id, $file ) {
	$hash = md5_file( $file );
	$path = get_attached_file( $id );
	$old  = get_post_meta( $id, '_ara_hash', true );
	if ( ! $old && $path && file_exists( $path ) ) {
		$old = md5_file( $path );
	}
	if ( $old === $hash || ! $path ) {
		return false;
	}
	$meta = wp_get_attachment_metadata( $id );
	if ( ! empty( $meta['sizes'] ) ) {
		foreach ( $meta['sizes'] as $size ) {
			$sized = path_join( dirname( $path ), $size['file'] );
			if ( file_exists( $sized ) ) {
				wp_delete_file( $sized );
			}
		}
	}
	if ( ! empty( $meta['original_image'] ) ) {
		$orig = path_join( dirname( $path ), $meta['original_image'] );
		if ( file_exists( $orig ) ) {
			wp_delete_file( $orig );
		}
	}
	if ( ! copy( $file, $path ) ) {
		return false;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $path ) );
	update_post_meta( $id, '_ara_hash', $hash );
	return true;
}

/** A page/post this importer created earlier (by its key). */
function ara_import_find( $key, $type ) {
	$q = get_posts(
		array(
			'post_type'      => $type,
			'post_status'    => array( 'publish', 'future', 'draft', 'private', 'pending' ),
			'meta_key'       => '_ara_key', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'lang'           => '',
		)
	);
	return $q ? (int) $q[0] : 0;
}

/** German (default) and English in Polylang, German without /de/ in the address. */
function ara_import_languages() {
	$log   = array();
	$model = PLL()->model;
	$have  = function_exists( 'pll_languages_list' ) ? pll_languages_list( array( 'fields' => 'slug' ) ) : array();
	foreach ( array(
		array( 'de_DE', 'Deutsch', 'de', 0, 'de' ),
		array( 'en_GB', 'English', 'en', 1, 'gb' ),
	) as $l ) {
		if ( in_array( $l[2], (array) $have, true ) ) {
			continue;
		}
		$args = array(
			'locale'     => $l[0],
			'name'       => $l[1],
			'slug'       => $l[2],
			'rtl'        => false,
			'term_group' => $l[3],
			'flag'       => $l[4],
		);
		$res  = isset( $model->languages ) && method_exists( $model->languages, 'add' ) ? $model->languages->add( $args ) : ( method_exists( $model, 'add_language' ) ? $model->add_language( $args ) : null );
		if ( is_wp_error( $res ) ) {
			$log[] = 'Polylang ' . $l[1] . ': ' . $res->get_error_message();
		} else {
			$log[] = 'Sprache ' . $l[1] . ' angelegt.';
		}
	}
	ara_pll_option(
		array(
			'default_lang'  => 'de',
			'hide_default'  => true,
			'force_lang'    => 1,
			'rewrite'       => true,
			'media_support' => false,
			'browser'       => false,
			'redirect_lang' => true, // the English front page is /en/, not /en/home/
		)
	);
	if ( method_exists( $model, 'clean_languages_cache' ) ) {
		$model->clean_languages_cache();
	}
	// content created before Polylang was active gets German
	if ( method_exists( $model, 'set_language_in_mass' ) ) {
		$model->set_language_in_mass( 'de' );
	}
	return $log;
}

/** Set Polylang options (3.7+ Options object, or the classic option array). */
function ara_pll_option( $values ) {
	$opts = PLL()->options ?? null;
	if ( is_object( $opts ) && method_exists( $opts, 'set' ) ) {
		foreach ( $values as $k => $v ) {
			$opts->set( $k, $v );
		}
		if ( method_exists( $opts, 'save' ) ) {
			$opts->save();
		}
		return;
	}
	$o = get_option( 'polylang', array() );
	update_option( 'polylang', array_merge( (array) $o, $values ) );
}

/** Main menu and legal menu in both languages (the design's lib/nav.ts). */
function ara_import_menus( $ids, $pll ) {
	$log   = array();
	$menus = array(
		'de' => array(
			'primary' => array(
				'Hauptmenü',
				array(
					array( 'Start', 'page', $ids['home-de'], 'Startseite' ),
					array( '1:1', 'page', $ids['offers-de'], '1:1 – Angebotsseite' ),
					array( 'About', 'page', $ids['about-de'], '' ),
					array( 'Speaking', 'custom', home_url( '/#speaking' ), '' ),
					array( 'Blog', 'page', $ids['blog-de'], '' ),
					array( 'Kontakt', 'custom', '#kontakt', '' ),
				),
			),
			'legal'   => array(
				'Rechtliches',
				array(
					array( 'Impressum', 'page', $ids['legal-de'], '' ),
					array( 'Datenschutzerklärung', 'page', $ids['privacy-de'], '' ),
				),
			),
		),
		'en' => array(
			'primary' => array(
				'Main menu',
				array(
					array( 'Home', 'page', $ids['home-en'], '' ),
					array( '1:1', 'page', $ids['offers-en'], '1:1 – offers' ),
					array( 'About', 'page', $ids['about-en'], '' ),
					array( 'Speaking', 'custom', ( function_exists( 'pll_home_url' ) ? untrailingslashit( pll_home_url( 'en' ) ) : home_url( '/en' ) ) . '/#speaking', '' ),
					array( 'Blog', 'page', $ids['blog-en'], '' ),
					array( 'Contact', 'custom', '#kontakt', '' ),
				),
			),
			'legal'   => array(
				'Legal',
				array(
					array( 'Legal notice', 'page', $ids['legal-en'], '' ),
					array( 'Privacy policy', 'page', $ids['privacy-en'], '' ),
				),
			),
		),
	);
	$assign = array();
	foreach ( $menus as $lang => $locs ) {
		foreach ( $locs as $loc => $m ) {
			$menu = wp_get_nav_menu_object( $m[0] );
			if ( $menu ) {
				$menu_id = (int) $menu->term_id;
			} else {
				$menu_id = (int) wp_create_nav_menu( $m[0] );
				foreach ( $m[1] as $pos => $it ) {
					$args = array(
						'menu-item-title'      => $it[0],
						'menu-item-attr-title' => $it[3],
						'menu-item-status'     => 'publish',
						'menu-item-position'   => $pos + 1,
					);
					if ( 'page' === $it[1] ) {
						$args += array(
							'menu-item-type'      => 'post_type',
							'menu-item-object'    => 'page',
							'menu-item-object-id' => $it[2],
						);
					} else {
						$args += array(
							'menu-item-type' => 'custom',
							'menu-item-url'  => $it[2],
						);
					}
					wp_update_nav_menu_item( $menu_id, 0, $args );
				}
				$log[] = "Menü „{$m[0]}“ angelegt.";
			}
			// Page items: WordPress leaves the label empty when it equals the page title, and then shows the page
			// title. Pin our labels, so renaming a page does not change (or lengthen) the menu. Own labels stay.
			$labels = array();
			foreach ( $m[1] as $it ) {
				if ( 'page' === $it[1] ) {
					$labels[ (int) $it[2] ] = $it[0];
				}
			}
			foreach ( (array) wp_get_nav_menu_items( $menu_id ) as $mi ) {
				$raw = get_post_field( 'post_title', $mi->ID, 'raw' );
				if ( 'post_type' === $mi->type && '' === $raw && isset( $labels[ (int) $mi->object_id ] ) ) {
					wp_update_post( array( 'ID' => $mi->ID, 'post_title' => $labels[ (int) $mi->object_id ] ) );
				}
			}
			$assign[ $loc ][ $lang ] = $menu_id;
		}
	}
	// WordPress itself: the German menus; Polylang: one menu per language and location
	$locations            = get_theme_mod( 'nav_menu_locations', array() );
	$locations['primary'] = $assign['primary']['de'];
	$locations['legal']   = $assign['legal']['de'];
	set_theme_mod( 'nav_menu_locations', $locations );
	if ( $pll ) {
		$theme = get_option( 'stylesheet' );
		$opts  = PLL()->options ?? null;
		$nav   = is_object( $opts ) && method_exists( $opts, 'get' ) ? (array) $opts->get( 'nav_menus' ) : (array) ( get_option( 'polylang', array() )['nav_menus'] ?? array() );
		$nav[ $theme ] = $assign;
		ara_pll_option( array( 'nav_menus' => $nav ) );
	}
	return $log;
}

add_action(
	'init',
	function () {
		if ( get_option( 'ara_flush_rewrite' ) ) {
			delete_option( 'ara_flush_rewrite' );
			flush_rewrite_rules( false );
		}
	},
	999
);

/* ───── admin page ───── */
add_action(
	'admin_menu',
	function () {
		add_theme_page( 'A.R. Setup', 'A.R. Setup', 'manage_options', 'ara-setup', 'ara_setup_page' );
	}
);

function ara_setup_page() {
	$log = array();
	if ( isset( $_POST['ara_setup'] ) && check_admin_referer( 'ara_setup' ) && current_user_can( 'manage_options' ) ) {
		$log = ara_run_import( ! empty( $_POST['ara_overwrite'] ) );
	}
	$plugins = array(
		'Polylang'        => function_exists( 'pll_current_language' ),
		'Rank Math SEO'   => class_exists( 'RankMath' ),
		'MC4WP: Mailchimp for WordPress' => function_exists( 'mc4wp_get_options' ),
	);
	?>
	<div class="wrap">
		<h1>A.R. ASCENDANCY – Setup</h1>
		<?php if ( $log ) : ?>
			<div class="notice notice-success"><p><?php echo implode( '<br>', array_map( 'esc_html', $log ) ); // phpcs:ignore ?></p></div>
		<?php endif; ?>
		<p>Legt alle Seiten des Designs auf Deutsch und Englisch an (Start, 1:1, About, Blog, Impressum, Datenschutz), den ersten Blogartikel, alle Bilder, die Menüs und die Spracheinstellungen.</p>
		<h2>Empfohlene Plugins</h2>
		<ul>
			<?php foreach ( $plugins as $name => $ok ) : ?>
				<li><?php echo $ok ? '✅' : '⚠️'; ?> <?php echo esc_html( $name ); ?> <?php echo $ok ? '' : '– bitte unter Plugins → Installieren hinzufügen und aktivieren (vor dem Setup)'; ?></li>
			<?php endforeach; ?>
			<?php if ( class_exists( 'RankMath\\Helper' ) && method_exists( 'RankMath\\Helper', 'is_invalid_registration' ) && \RankMath\Helper::is_invalid_registration() ) : ?>
				<li>⚠️ <strong>Rank Math ist noch nicht eingerichtet</strong> und gibt deshalb keine Titel, Beschreibungen und Vorschaubilder aus. Unter <a href="<?php echo esc_url( admin_url( 'admin.php?page=rank-math-registration' ) ); ?>">Rank Math → Einrichtung</a> ein kostenloses Konto verbinden oder unten „Skip“ wählen, den Assistenten beenden und danach dieses Setup erneut ausführen.</li>
			<?php endif; ?>
		</ul>
		<form method="post">
			<?php wp_nonce_field( 'ara_setup' ); ?>
			<p><label><input type="checkbox" name="ara_overwrite" value="1"> Vorhandene Seiten mit den Inhalten aus dem Design <strong>überschreiben</strong> (Änderungen gehen verloren)</label></p>
			<p><button class="button button-primary button-hero" name="ara_setup" value="1"><?php echo get_option( 'ara_setup_done' ) ? 'Setup erneut ausführen (fehlende Inhalte ergänzen)' : 'Setup starten'; ?></button></p>
		</form>
	</div>
	<?php
}

/** Reminder after activating the theme. */
add_action(
	'admin_notices',
	function () {
		if ( get_option( 'ara_setup_done' ) || ! current_user_can( 'manage_options' ) || ( isset( $_GET['page'] ) && 'ara-setup' === $_GET['page'] ) ) { // phpcs:ignore
			return;
		}
		printf( '<div class="notice notice-info"><p><strong>A.R. ASCENDANCY:</strong> Seiten, Bilder und Menüs mit einem Klick anlegen: <a href="%s">Design → A.R. Setup</a></p></div>', esc_url( admin_url( 'themes.php?page=ara-setup' ) ) );
	}
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'ara setup',
		function ( $args, $assoc ) {
			foreach ( ara_run_import( ! empty( $assoc['overwrite'] ) ) as $line ) {
				WP_CLI::log( $line );
			}
		}
	);
}

/**
 * The brand icon as Site Icon (Customize → Site Identity), unless one is set already: browser tab,
 * bookmarks, phone home screen. WordPress makes its icon sizes from it, as when it is chosen by hand.
 */
function ara_import_site_icon() {
	$current = (int) get_option( 'site_icon' );
	$ours    = $current && 'site-icon.png' === get_post_meta( $current, '_ara_source', true );
	if ( $current && wp_attachment_is_image( $current ) && ! $ours ) {
		return array(); // an icon she chose herself stays
	}
	$before = $ours ? get_post_meta( $current, '_ara_hash', true ) : '';
	require_once ABSPATH . 'wp-admin/includes/class-wp-site-icon.php';
	$icon = new WP_Site_Icon();
	add_filter( 'intermediate_image_sizes_advanced', array( $icon, 'additional_sizes' ) );
	$id = ara_import_media( ARA_DIR . '/assets/images/site-icon.png', 'site-icon.png' );
	remove_filter( 'intermediate_image_sizes_advanced', array( $icon, 'additional_sizes' ) );
	if ( is_wp_error( $id ) || ! $id ) {
		return array( 'Website-Icon: ' . ( is_wp_error( $id ) ? $id->get_error_message() : 'nicht angelegt' ) );
	}
	update_post_meta( $id, '_wp_attachment_context', 'site-icon' );
	update_option( 'site_icon', $id );
	if ( $ours ) {
		// the theme's own icon: refreshed in place when the theme brings a new one
		return $before !== get_post_meta( $id, '_ara_hash', true ) ? array( 'Website-Icon (Favicon) aktualisiert.' ) : array();
	}
	return array( 'Website-Icon (Favicon) gesetzt.' );
}
