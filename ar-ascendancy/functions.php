<?php
/**
 * A.R. ASCENDANCY theme.
 *
 * inc/setup.php       theme supports, menus, scripts and styles
 * inc/i18n.php        language helpers (Polylang) and the theme's own texts in DE and EN
 * inc/customizer.php  brand colours, links and texts (Appearance → Customize)
 * inc/template.php    logo, arrow, navigation and language switch used by the templates
 * inc/blocks.php      renders the editable blocks with the design's exact markup
 * inc/newsletter.php  newsletter form and Mailchimp sign-up (MC4WP)
 * inc/importer.php    Appearance → A.R. Setup: creates all pages, posts, menus and languages
 */

defined( 'ABSPATH' ) || exit;

define( 'ARA_VERSION', '1.3.1' );
define( 'ARA_DIR', get_template_directory() );
define( 'ARA_URI', get_template_directory_uri() );

require ARA_DIR . '/inc/setup.php';
require ARA_DIR . '/inc/i18n.php';
require ARA_DIR . '/inc/customizer.php';
require ARA_DIR . '/inc/template.php';
require ARA_DIR . '/inc/blocks.php';
require ARA_DIR . '/inc/newsletter.php';
require ARA_DIR . '/inc/consent.php';
require ARA_DIR . '/inc/seo.php';
require ARA_DIR . '/inc/webp.php';
require ARA_DIR . '/inc/importer.php';
