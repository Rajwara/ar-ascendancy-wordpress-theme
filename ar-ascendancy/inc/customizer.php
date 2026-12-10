<?php
/**
 * Appearance → Customize:
 *  - "A.R. Farben": the nine brand colours. Changing one changes it everywhere on the site at once,
 *    and the same colours are offered in the colour picker of every block.
 *  - "A.R. Links": Calendly, e-mail, LinkedIn, YouTube.
 *  - "A.R. Texte": the fixed texts of header and footer, German and English.
 */

defined( 'ABSPATH' ) || exit;

/** slug => [label, default]. The slugs are the ones the design's CSS uses (--color-…). */
function ara_colors() {
	return array(
		'cream'      => array( __( 'Hintergrund (Creme)', 'ar-ascendancy' ), '#efe6df' ),
		'cream-soft' => array( __( 'Hintergrund hell (zweite Fläche)', 'ar-ascendancy' ), '#f4ede7' ),
		'cream-deep' => array( __( 'Hintergrund dunkler (Bildflächen)', 'ar-ascendancy' ), '#e7dcd3' ),
		'logo'       => array( __( 'Logo', 'ar-ascendancy' ), '#d6c1a3' ),
		'gold'       => array( __( 'Akzent / Gold', 'ar-ascendancy' ), '#d2b799' ),
		'gold-line'  => array( __( 'Linien (Gold dunkler)', 'ar-ascendancy' ), '#c9ad8c' ),
		'brown'      => array( __( 'Text & Überschriften', 'ar-ascendancy' ), '#4a3434' ),
		'brown-soft' => array( __( 'Text hell', 'ar-ascendancy' ), '#6e5a5a' ),
		'burgundy'   => array( __( '„Her Ascendancy“ & Hover', 'ar-ascendancy' ), '#7c4242' ),
	);
}

function ara_color( $slug ) {
	$c = ara_colors();
	$v = get_theme_mod( 'ara_color_' . str_replace( '-', '_', $slug ), $c[ $slug ][1] );
	return sanitize_hex_color( $v ) ? $v : $c[ $slug ][1];
}

/** :root overrides for the colours that differ from the design's defaults (empty when nothing changed). */
function ara_brand_css() {
	$out = '';
	foreach ( ara_colors() as $slug => $c ) {
		$v = ara_color( $slug );
		if ( strtolower( $v ) !== strtolower( $c[1] ) ) {
			$out .= "--color-{$slug}:{$v};";
		}
	}
	return $out ? ":root{{$out}}" : '';
}

/** Links used in several places. */
function ara_link( $key ) {
	$defaults = array(
		'calendly' => 'https://calendly.com/cocoxchanels/clientcheck-in',
		'email'    => 'office@ar-ascendancy.com',
		'linkedin' => 'https://www.linkedin.com/in/alina-rogall-502749411/',
		'youtube'  => '',
	);
	$v = get_theme_mod( 'ara_link_' . $key, $defaults[ $key ] ?? '' );
	return '' === trim( (string) $v ) ? ( $defaults[ $key ] ?? '' ) : $v;
}

/** The colour palette of the block editor follows the brand colours above. */
add_filter(
	'wp_theme_json_data_theme',
	function ( $theme_json ) {
		$palette = array();
		foreach ( ara_colors() as $slug => $c ) {
			$palette[] = array(
				'slug'  => $slug,
				'name'  => wp_strip_all_tags( $c[0] ),
				'color' => ara_color( $slug ),
			);
		}
		return $theme_json->update_with(
			array(
				'version'  => 3,
				'settings' => array( 'color' => array( 'palette' => $palette ) ),
			)
		);
	}
);

add_action(
	'customize_register',
	function ( WP_Customize_Manager $wp ) {
		$wp->add_panel(
			'ara',
			array(
				'title'    => 'A.R. ASCENDANCY',
				'priority' => 20,
			)
		);

		/* colours */
		$wp->add_section(
			'ara_colors',
			array(
				'title'       => __( 'Farben', 'ar-ascendancy' ),
				'panel'       => 'ara',
				'description' => __( 'Eine Farbe hier ändert sie auf der ganzen Website (Deutsch und Englisch) und in der Farbauswahl jedes Blocks.', 'ar-ascendancy' ),
			)
		);
		foreach ( ara_colors() as $slug => $c ) {
			$id = 'ara_color_' . str_replace( '-', '_', $slug );
			$wp->add_setting(
				$id,
				array(
					'default'           => $c[1],
					'sanitize_callback' => 'sanitize_hex_color',
				)
			);
			$wp->add_control(
				new WP_Customize_Color_Control(
					$wp,
					$id,
					array(
						'label'       => $c[0],
						'description' => $c[1],
						'section'     => 'ara_colors',
					)
				)
			);
		}

		/* links */
		$wp->add_section(
			'ara_links',
			array(
				'title' => __( 'Links', 'ar-ascendancy' ),
				'panel' => 'ara',
			)
		);
		$links = array(
			'calendly' => array( __( 'Calendly-Link (alle „Erstgespräch“-Buttons)', 'ar-ascendancy' ), 'esc_url_raw', 'https://calendly.com/cocoxchanels/clientcheck-in' ),
			'email'    => array( __( 'E-Mail-Adresse (Fußzeile)', 'ar-ascendancy' ), 'sanitize_email', 'office@ar-ascendancy.com' ),
			'linkedin' => array( __( 'LinkedIn-Profil', 'ar-ascendancy' ), 'esc_url_raw', 'https://www.linkedin.com/in/alina-rogall-502749411/' ),
			'youtube'  => array( __( 'YouTube-Kanal (leer = Symbol ohne Ziel)', 'ar-ascendancy' ), 'esc_url_raw', '' ),
		);
		foreach ( $links as $key => $l ) {
			$wp->add_setting(
				'ara_link_' . $key,
				array(
					'default'           => $l[2],
					'sanitize_callback' => $l[1],
				)
			);
			$wp->add_control(
				'ara_link_' . $key,
				array(
					'label'   => $l[0],
					'section' => 'ara_links',
					'type'    => 'email' === $key ? 'email' : 'url',
				)
			);
		}

		/* texts */
		$wp->add_section(
			'ara_texts',
			array(
				'title'       => __( 'Texte (Kopf- und Fußzeile)', 'ar-ascendancy' ),
				'panel'       => 'ara',
				'description' => __( 'Leer lassen = Text aus dem Design. Die Texte der Seiten selbst bearbeitest du direkt auf der Seite.', 'ar-ascendancy' ),
			)
		);
		foreach ( ara_editable_texts() as $key => $label ) {
			foreach ( array( 'de' => 'Deutsch', 'en' => 'English' ) as $lang => $lname ) {
				$id = "ara_text_{$key}_{$lang}";
				$wp->add_setting(
					$id,
					array(
						'default'           => '',
						'sanitize_callback' => 'ara_sanitize_text',
					)
				);
				$wp->add_control(
					$id,
					array(
						'label'       => "{$label} ({$lname})",
						'section'     => 'ara_texts',
						'type'        => 'text',
						'input_attrs' => array( 'placeholder' => wp_strip_all_tags( ara_texts()[ $lang ][ $key ] ) ),
					)
				);
			}
		}
	}
);

function ara_sanitize_text( $v ) {
	return wp_kses( (string) $v, array( 'br' => array() ) );
}
