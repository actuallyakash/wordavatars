<?php
/**
 * Uninstall cleanup: removes all data the plugin has stored.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// User meta lives in a single, network-wide table — no per-site loop needed,
// even on multisite.
$wpdb->delete( $wpdb->usermeta, [ 'meta_key' => '_wordavatars_config' ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

delete_option( 'wordavatars_db_version' );
