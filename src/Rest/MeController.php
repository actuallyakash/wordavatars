<?php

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

final class MeController extends WP_REST_Controller {
	public function __construct( private readonly Registry $registry ) {
		$this->namespace = 'wordavatars/v1';
		$this->rest_base = 'me';
	}

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_item' ],
					'permission_callback' => [ $this, 'check_logged_in' ],
				],
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ $this, 'update_item' ],
					'permission_callback' => [ $this, 'check_logged_in' ],
				],
				[
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => [ $this, 'delete_item' ],
					'permission_callback' => [ $this, 'check_logged_in' ],
				],
			]
		);
	}

	public function check_logged_in(): bool {
		return is_user_logged_in();
	}

	public function get_item( WP_REST_Request $request ): WP_REST_Response {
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

		$config = generate_identicon_config( $theme, $user->user_email );

		return new WP_REST_Response(
			[
				'config' => $config,
				'source' => 'identicon',
			]
		);
	}

	public function update_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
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

	public function delete_item( WP_REST_Request $request ): WP_REST_Response {
		delete_user_meta( get_current_user_id(), '_wordavatars_config' );

		return new WP_REST_Response( [ 'deleted' => true ] );
	}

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
