<?php
/**
 * Plugin Name: WordAvatars
 * Plugin URI: https://wordpress.org/plugins/wordavatars/
 * Description: Design your own avatar inside WordPress — replaces Gravatar with a local, privacy-friendly avatar generator.
 * Version: 0.1.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Author: Akash Gupta
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wordavatars
 *
 * @package WordAvatars
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WORDAVATARS_VERSION', '0.1.0' );
define( 'WORDAVATARS_FILE', __FILE__ );
define( 'WORDAVATARS_DIR', __DIR__ );
define( 'WORDAVATARS_SCHEMA_VERSION', 1 );

spl_autoload_register(
	function ( string $class_name ): void {
		$prefix = 'WordAvatars\\';

		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( $prefix ) );
		$path     = WORDAVATARS_DIR . '/src/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( file_exists( $path ) ) {
			require $path;
		}
	}
);

register_activation_hook( __FILE__, [ 'WordAvatars\\Plugin', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'WordAvatars\\Plugin', 'deactivate' ] );

WordAvatars\Plugin::boot();
