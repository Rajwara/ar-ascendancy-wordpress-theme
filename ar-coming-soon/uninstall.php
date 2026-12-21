<?php
/**
 * Removing the plugin also removes its settings.
 *
 * @package ar-coming-soon
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'arcs_options' );
