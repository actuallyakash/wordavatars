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

/**
 * Deletes the plugin's options for the current site.
 */
$wordavatars_delete_options = static function (): void {
	delete_option( 'wordavatars_db_version' );
	delete_option( 'wordavatars_settings' );
};

// Options are stored per site, unlike user meta.
if ( is_multisite() ) {
	$wordavatars_site_ids = get_sites(
		[
			'fields' => 'ids',
			'number' => 0,
		]
	);

	foreach ( $wordavatars_site_ids as $wordavatars_site_id ) {
		switch_to_blog( (int) $wordavatars_site_id );
		$wordavatars_delete_options();
		restore_current_blog();
	}
} else {
	$wordavatars_delete_options();
}

// Composed SVGs; only possible when a persistent object cache supports group flushes.
if ( wp_cache_supports( 'flush_group' ) ) {
	wp_cache_flush_group( 'wordavatars' );
}
