<?php
/**
 * REST controller for the current user's avatar config.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars\Rest;

use WordAvatars\Theme\Registry;
use WP_Error;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

use function WordAvatars\Avatar\generate_identicon_config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exposes GET/PUT/DELETE /wordavatars/v1/me, always operating on the
 * current user — there is deliberately no user_id parameter.
 */
final class MeController extends WP_REST_Controller {
	/**
	 * REST namespace for all plugin routes.
	 */
	private const ROUTE_NAMESPACE = 'wordavatars/v1';

	/**
	 * Constructor.
	 *
	 * @param Registry $registry Theme registry for validation and identicons.
	 */
	public function __construct( private readonly Registry $registry ) {
		$this->namespace = self::ROUTE_NAMESPACE;
		$this->rest_base = 'me';
	}

	/**
	 * Registers the /me route.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/' . $this->rest_base,
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_config' ],
					'permission_callback' => [ $this, 'check_logged_in' ],
				],
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ $this, 'update_config' ],
					'permission_callback' => [ $this, 'check_logged_in' ],
				],
				[
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => [ $this, 'delete_config' ],
					'permission_callback' => [ $this, 'check_logged_in' ],
				],
			]
		);
	}

	/**
	 * Permission callback: any logged-in user.
	 */
	public function check_logged_in(): bool {
		return is_user_logged_in();
	}

	/**
	 * Returns the current user's saved config, or their identicon-derived
	 * starter config when nothing is saved yet.
	 *
	 * @param WP_REST_Request $request Current request.
	 */
	public function get_config( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$user_id = get_current_user_id();
		$raw     = get_user_meta( $user_id, '_wordavatars_config', true );

		if ( is_string( $raw ) && '' !== $raw ) {
			$decoded = json_decode( $raw, true );

			if ( is_array( $decoded ) ) {
				return new WP_REST_Response(
					[
						'config' => $decoded,
						'source' => 'saved',
					]
				);
			}
		}

		$theme = $this->registry->get( $this->registry->default_slug() );
		$user  = get_userdata( $user_id );

		if ( null === $theme || false === $user ) {
			return new WP_Error( 'wordavatars_unavailable', __( 'Avatar data is unavailable.', 'wordavatars' ), [ 'status' => 500 ] );
		}

		$config = generate_identicon_config( $theme, $user->user_email );

		return new WP_REST_Response(
			[
				'config' => $config,
				'source' => 'identicon',
			]
		);
	}

	/**
	 * Validates and saves the current user's config (full-object replace).
	 *
	 * @param WP_REST_Request $request Current request.
	 */
	public function update_config( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$config = $request->get_json_params();

		$error = $this->validate_config( $config );

		if ( null !== $error ) {
			return $error;
		}

		update_user_meta( get_current_user_id(), '_wordavatars_config', wp_json_encode( $config ) );

		return new WP_REST_Response(
			[
				'config' => $config,
				'source' => 'saved',
			]
		);
	}

	/**
	 * Deletes the current user's saved config; they revert to their identicon.
	 *
	 * @param WP_REST_Request $request Current request.
	 */
	public function delete_config( WP_REST_Request $request ): WP_REST_Response {
		delete_user_meta( get_current_user_id(), '_wordavatars_config' );

		return new WP_REST_Response( [ 'deleted' => true ] );
	}

	/**
	 * Strictly validates an incoming config against the theme it names.
	 *
	 * @param mixed $config Decoded request body.
	 *
	 * @return WP_Error|null An error to return, or null when valid.
	 */
	private function validate_config( mixed $config ): ?WP_Error {
		if ( ! is_array( $config ) ) {
			return new WP_Error( 'wordavatars_invalid_config', __( 'Config must be a JSON object.', 'wordavatars' ), [ 'status' => 400 ] );
		}

		$theme_slug = $config['theme'] ?? null;
		$theme      = is_string( $theme_slug ) ? $this->registry->get( $theme_slug ) : null;

		if ( null === $theme ) {
			return new WP_Error( 'wordavatars_unknown_theme', __( 'Unknown theme.', 'wordavatars' ), [ 'status' => 400 ] );
		}

		$parts = $config['parts'] ?? null;

		if ( ! is_array( $parts ) ) {
			return new WP_Error( 'wordavatars_invalid_parts', __( 'Config parts must be an object.', 'wordavatars' ), [ 'status' => 400 ] );
		}

		foreach ( $parts as $type => $value ) {
			if ( ! $theme->has_part_type( (string) $type ) || ! is_string( $value ) || ! $theme->has_part_value( (string) $type, $value ) ) {
				return new WP_Error(
					'wordavatars_invalid_part_value',
					/* translators: %s: part type name */
					sprintf( __( 'Invalid value for part "%s".', 'wordavatars' ), (string) $type ),
					[ 'status' => 400 ]
				);
			}
		}

		$colors = $config['colors'] ?? null;

		if ( ! is_array( $colors ) ) {
			return new WP_Error( 'wordavatars_invalid_colors', __( 'Config colors must be an object.', 'wordavatars' ), [ 'status' => 400 ] );
		}

		foreach ( $colors as $key => $value ) {
			if ( ! $theme->has_color( (string) $key ) || ! is_string( $value ) || 1 !== preg_match( '/^#[0-9a-fA-F]{6}$/', $value ) ) {
				return new WP_Error(
					'wordavatars_invalid_color_value',
					/* translators: %s: color key name */
					sprintf( __( 'Invalid value for color "%s".', 'wordavatars' ), (string) $key ),
					[ 'status' => 400 ]
				);
			}
		}

		return null;
	}
}
