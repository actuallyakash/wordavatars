<?php
/**
 * Plugin bootstrap.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires every plugin component into WordPress.
 */
final class Plugin {
	/**
	 * Loads function files and registers all hooks.
	 */
	public static function boot(): void {
		require_once WORDAVATARS_DIR . '/src/Avatar/composer.php';
		require_once WORDAVATARS_DIR . '/src/Avatar/identicon.php';
		require_once WORDAVATARS_DIR . '/src/Endpoint/url.php';

		add_action( 'plugins_loaded', [ self::class, 'load_textdomain' ] );

		( new \WordAvatars\Settings() )->register();

		if ( ! \WordAvatars\Settings::is_enabled() ) {
			return;
		}

		$registry = new \WordAvatars\Theme\Registry();

		( new \WordAvatars\Endpoint\SvgEndpoint( $registry ) )->register();

		( new \WordAvatars\Avatar\Renderer( $registry ) )->register();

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

	/**
	 * Loads the plugin text domain.
	 */
	public static function load_textdomain(): void {
		load_plugin_textdomain( 'wordavatars', false, dirname( plugin_basename( WORDAVATARS_FILE ) ) . '/languages' );
	}

	/**
	 * Activation hook: seeds options and flushes rewrite rules.
	 */
	public static function activate(): void {
		if ( false === get_option( 'wordavatars_db_version' ) ) {
			add_option( 'wordavatars_db_version', 1 );
		}

		if ( false === get_option( 'wordavatars_settings' ) ) {
			add_option( 'wordavatars_settings', [ 'enabled' => false ] );
		}

		// init has already fired by the time the activation hook runs, so the
		// SVG endpoint's rewrite rule isn't in memory yet — register it here
		// directly, or flush_rewrite_rules() would serialize a rule set that
		// doesn't include ours until the next request.
		( new \WordAvatars\Endpoint\SvgEndpoint( new \WordAvatars\Theme\Registry() ) )->add_rewrite_rule();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation hook: removes the plugin's rewrite rule.
	 */
	public static function deactivate(): void {
		global $wp_rewrite;

		// The rule was registered on init earlier in this same request, so a
		// plain flush would write it straight back into the stored rules.
		unset( $wp_rewrite->extra_rules_top[ \WordAvatars\Endpoint\SvgEndpoint::REWRITE_REGEX ] );
		flush_rewrite_rules();
	}
}
