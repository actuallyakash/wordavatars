<?php

declare(strict_types=1);

namespace WordAvatars;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Assets {
	public static function enqueue_customizer(): void {
		$manifest_path = WORDAVATARS_DIR . '/dist/.vite/manifest.json';

		if ( ! file_exists( $manifest_path ) ) {
			return;
		}

		$manifest = json_decode( (string) file_get_contents( $manifest_path ), true );
		$entry    = $manifest['src-js/customizer/index.js'] ?? null;

		if ( null === $entry ) {
			return;
		}

		$js_url = plugins_url( 'dist/' . $entry['file'], WORDAVATARS_FILE );

		wp_enqueue_script( 'wordavatars-customizer', $js_url, [ 'wp-api-fetch', 'wp-i18n' ], WORDAVATARS_VERSION, true );
		wp_set_script_translations( 'wordavatars-customizer', 'wordavatars' );

		foreach ( $entry['css'] ?? [] as $css_file ) {
			wp_enqueue_style( 'wordavatars-customizer', plugins_url( 'dist/' . $css_file, WORDAVATARS_FILE ), [], WORDAVATARS_VERSION );
		}
	}
}
