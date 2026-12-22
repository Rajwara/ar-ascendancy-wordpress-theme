<?php
/**
 * Lighter photos: a WebP copy next to every JPEG/PNG in the media library (about 40 % smaller at the same
 * look), served in place of the original on the site.
 *
 * - The copy is named after the original plus ".webp" (home-hero-768x960.jpg → home-hero-768x960.jpg.webp),
 *   so the original stays untouched and is still used everywhere else (Rank Math share image, downloads,
 *   the editor).
 * - Only the src/srcset addresses of <img> and <source> change; the markup stays exactly the same, so
 *   layout, animations and the editor are not affected.
 * - Copies are made when a picture is uploaded or edited, and for pictures already in the library by
 *   Design → A.R. Setup. A picture without a copy is simply served as before.
 * - The rare old browser without WebP (Safari before macOS 11) falls back to the original by itself.
 *
 * @package ar-ascendancy
 */

defined( 'ABSPATH' ) || exit;

/** Quality of the WebP copies: visually the same as WordPress's JPEGs (quality 82). */
function ara_webp_quality() {
	return (int) apply_filters( 'ara_webp_quality', 82 );
}

/** Whether this server can write WebP at all. */
function ara_webp_supported() {
	static $ok = null;
	if ( null === $ok ) {
		$ok = (bool) apply_filters( 'ara_webp_enabled', wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) );
	}
	return $ok;
}

/** All files of an attachment (original, scaled copy and sub-sizes) as absolute paths. */
function ara_webp_files( $id, $meta = null ) {
	$file = get_attached_file( $id, true );
	if ( ! $file ) {
		return array();
	}
	$meta  = is_array( $meta ) ? $meta : wp_get_attachment_metadata( $id );
	$dir   = trailingslashit( dirname( $file ) );
	$files = array( $file );
	if ( ! empty( $meta['original_image'] ) ) {
		$files[] = $dir . $meta['original_image'];
	}
	foreach ( (array) ( $meta['sizes'] ?? array() ) as $size ) {
		if ( ! empty( $size['file'] ) ) {
			$files[] = $dir . $size['file'];
		}
	}
	return array_values( array_unique( array_filter( $files, 'ara_webp_source_type' ) ) );
}

/** JPEG and PNG get a copy; everything else (SVG, GIF, WebP itself) is left alone. */
function ara_webp_source_type( $file ) {
	return (bool) preg_match( '/\.(jpe?g|png)$/i', $file );
}

/**
 * Write the missing WebP copies of one attachment. Returns the number written, or -1 when the time
 * budget ran out before all were done.
 */
function ara_webp_make( $id, $meta = null, $deadline = 0 ) {
	if ( ! ara_webp_supported() ) {
		return 0;
	}
	$made = 0;
	foreach ( ara_webp_files( $id, $meta ) as $src ) {
		$dest = $src . '.webp';
		if ( ! file_exists( $src ) || ( file_exists( $dest ) && filemtime( $dest ) >= filemtime( $src ) ) ) {
			continue; // copy is up to date (a replaced original, e.g. a refreshed photo, gets a new one)
		}
		if ( $deadline && microtime( true ) > $deadline ) {
			return -1;
		}
		$editor = wp_get_image_editor( $src );
		if ( is_wp_error( $editor ) ) {
			continue;
		}
		// WordPress resets the quality when the format changes (to 86 for WebP): set it for these saves only
		$q = function ( $quality, $mime = '' ) {
			return 'image/webp' === $mime ? ara_webp_quality() : $quality;
		};
		add_filter( 'wp_editor_set_quality', $q, 99, 2 );
		$editor->set_quality( ara_webp_quality() );
		$saved = $editor->save( $dest, 'image/webp' );
		remove_filter( 'wp_editor_set_quality', $q, 99 );
		if ( is_wp_error( $saved ) || ! file_exists( $dest ) ) {
			continue;
		}
		// a WebP that is not smaller (rare: tiny flat graphics) is not worth serving
		if ( filesize( $dest ) >= filesize( $src ) ) {
			wp_delete_file( $dest );
			continue;
		}
		++$made;
	}
	return $made;
}

/* Upload, edit, regenerate: WordPress saves the attachment's sizes through this filter each time. */
add_filter(
	'wp_update_attachment_metadata',
	function ( $meta, $id ) {
		if ( is_array( $meta ) && wp_attachment_is_image( $id ) ) {
			ara_webp_make( $id, $meta );
		}
		return $meta;
	},
	10,
	2
);

/* When WordPress deletes a picture file, its copy goes with it. */
add_filter(
	'wp_delete_file',
	function ( $file ) {
		if ( is_string( $file ) && ara_webp_source_type( $file ) && file_exists( $file . '.webp' ) ) {
			@unlink( $file . '.webp' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		}
		return $file;
	}
);

/** A.R. Setup: copies for the pictures already in the library, in portions of a few seconds. */
function ara_webp_backfill( $budget = 15 ) {
	if ( ! ara_webp_supported() ) {
		return array( 'Hinweis: Dieser Server kann keine WebP-Bilder erzeugen; die Fotos werden wie bisher als JPEG ausgeliefert.' );
	}
	$deadline = microtime( true ) + $budget;
	$made     = 0;
	$open     = false;
	$ids      = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => array( 'image/jpeg', 'image/png' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	foreach ( $ids as $id ) {
		$n = ara_webp_make( $id, null, $deadline );
		if ( $n < 0 ) {
			$open = true;
			break;
		}
		$made += $n;
	}
	if ( $open ) {
		return array( "{$made} leichtere WebP-Bildversionen erstellt. Noch nicht alle fertig: bitte „Setup ausführen“ noch einmal klicken." );
	}
	return array( $made ? "{$made} leichtere WebP-Bildversionen erstellt (schnelleres Laden)." : 'Alle Bilder haben bereits leichtere WebP-Versionen.' );
}

/* ───── Front end: serve the copies ───── */

/** Upload folder address and path, for turning an image address into a file path. */
function ara_webp_uploads() {
	static $u = null;
	if ( null === $u ) {
		$d = wp_get_upload_dir();
		$u = array( set_url_scheme( $d['baseurl'] ), $d['basedir'] );
	}
	return $u;
}

/** The WebP address for an upload address, if that copy exists; otherwise the address unchanged. */
function ara_webp_url( $url ) {
	static $seen = array();
	if ( isset( $seen[ $url ] ) ) {
		return $seen[ $url ];
	}
	$out = $url;
	list( $base, $dir ) = ara_webp_uploads();
	$plain = set_url_scheme( $url );
	if ( ara_webp_source_type( strtok( $plain, '?' ) ) && 0 === strpos( $plain, $base . '/' ) ) {
		$rel = rawurldecode( strtok( substr( $plain, strlen( $base ) ), '?' ) );
		if ( false === strpos( $rel, '..' ) && file_exists( $dir . $rel . '.webp' ) ) {
			$out = strtok( $url, '?' ) . '.webp';
		}
	}
	$seen[ $url ] = $out;
	return $out;
}

/** Rewrite the src and srcset of every <img> and <source> in a piece of HTML. */
function ara_webp_html( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, 'src' ) || is_admin() || is_feed() || ! ara_webp_supported() ) {
		return $html;
	}
	return preg_replace_callback(
		'/<(?:img|source)\b[^>]*>/i',
		function ( $tag ) {
			return preg_replace_callback(
				'/\s(src|srcset)=(["\'])(.*?)\2/i',
				function ( $a ) {
					$val = preg_replace_callback(
						'#[^\s,]+\.(?:jpe?g|png)(?:\?[^\s,]*)?(?=[\s,]|$)#i',
						function ( $u ) {
							return esc_url( ara_webp_url( html_entity_decode( $u[0] ) ) );
						},
						$a[3]
					);
					return ' ' . $a[1] . '=' . $a[2] . $val . $a[2];
				},
				$tag[0]
			);
		},
		$html
	);
}
add_filter( 'the_content', 'ara_webp_html', 99 );
add_filter( 'post_thumbnail_html', 'ara_webp_html', 99 );
add_filter( 'wp_get_attachment_image', 'ara_webp_html', 99 );

/* Fallback for the few browsers without WebP: put the original back if a copy cannot be shown. */
add_action(
	'wp_head',
	function () {
		if ( ! ara_webp_supported() ) {
			return;
		}
		echo '<script>addEventListener("error",function(e){var i=e.target;if(i&&i.tagName==="IMG"&&!i.dataset.jpg&&/\.webp(\s|,|$)/.test((i.getAttribute("srcset")||"")+" "+i.src)){i.dataset.jpg=1;var p=i.parentNode;if(p&&p.tagName==="PICTURE"){p.querySelectorAll("source").forEach(function(s){s.srcset=s.srcset.replace(/\.webp(?=[\s,]|$)/g,"")})}if(i.srcset)i.srcset=i.srcset.replace(/\.webp(?=[\s,]|$)/g,"");i.src=i.src.replace(/\.webp$/,"")}},true);</script>' . "\n";
	},
	1
);
