<?php

declare(strict_types=1);

namespace WordAvatars;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {
	public static function boot(): void {
		require_once WORDAVATARS_DIR . '/src/Avatar/composer.php';
		require_once WORDAVATARS_DIR . '/src/Avatar/identicon.php';
		require_once WORDAVATARS_DIR . '/src/Endpoint/url.php';

		add_action( 'plugins_loaded', [ self::class, 'load_textdomain' ] );

		$registry = new \WordAvatars\Theme\Registry();

		( new \WordAvatars\Endpoint\SvgEndpoint( $registry ) )->register();

		if ( function_exists( 'sodium_crypto_secretbox' ) ) {
			( new \WordAvatars\Avatar\Renderer( $registry ) )->register();
		}

		add_action(
			'rest_api_init',
			static function () use ( $registry ): void {
				( new \WordAvatars\Rest\ThemesController( $registry ) )->register_routes();
				( new \WordAvatars\Rest\MeController( $registry ) )->register_routes();
			}
		);

		if ( is_admin() ) {
			( new \WordAvatars\ProfileScreen() )->register();
		}

		( new \WordAvatars\Block() )->register();
	}

	public static function load_textdomain(): void {
		load_plugin_textdomain( 'wordavatars', false, dirname( plugin_basename( WORDAVATARS_FILE ) ) . '/languages' );
	}

	public static function activate(): void {
		if ( false === get_option( 'wordavatars_db_version' ) ) {
			add_option( 'wordavatars_db_version', 1 );
		}

		// init has already fired by the time the activation hook runs, so the
		// SVG endpoint's rewrite rule isn't in memory yet — register it here
		// directly, or flush_rewrite_rules() would serialize a rule set that
		// doesn't include ours until the next request.
		( new \WordAvatars\Endpoint\SvgEndpoint( new \WordAvatars\Theme\Registry() ) )->add_rewrite_rule();
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
