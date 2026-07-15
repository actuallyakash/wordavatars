<?php
/**
 * Built-asset enqueueing.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves hashed bundle filenames from the Vite manifest and enqueues them.
 */
final class Assets {
	/**
	 * Enqueues the customizer JS bundle and its CSS.
	 */
	public static function enqueue_customizer(): void {
		$manifest_path = WORDAVATARS_DIR . '/dist/.vite/manifest.json';

		if ( ! file_exists( $manifest_path ) ) {
			return;
		}

		$manifest = json_decode( (string) file_get_contents( $manifest_path ), true );

		if ( ! is_array( $manifest ) ) {
			return;
		}

		$entry = $manifest['src-js/customizer/index.js'] ?? null;

		if ( ! is_array( $entry ) || ! isset( $entry['file'] ) || ! is_string( $entry['file'] ) ) {
			return;
		}

		$js_url = plugins_url( 'dist/' . $entry['file'], WORDAVATARS_FILE );

		wp_enqueue_script( 'wordavatars-customizer', $js_url, [ 'wp-api-fetch', 'wp-i18n' ], WORDAVATARS_VERSION, true );
		wp_set_script_translations( 'wordavatars-customizer', 'wordavatars' );

		$css_files = isset( $entry['css'] ) && is_array( $entry['css'] ) ? $entry['css'] : [];

		foreach ( $css_files as $css_file ) {
			if ( is_string( $css_file ) ) {
				wp_enqueue_style( 'wordavatars-customizer', plugins_url( 'dist/' . $css_file, WORDAVATARS_FILE ), [], WORDAVATARS_VERSION );
			}
		}
	}
}
