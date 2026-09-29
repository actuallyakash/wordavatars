<?php
/**
 * REST controller for theme discovery and manifests.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars\Rest;

use WordAvatars\Theme\Registry;
use WordAvatars\Theme\Theme;
use WP_Error;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exposes GET /wordavatars/v1/themes and GET /wordavatars/v1/themes/{slug}.
 */
final class ThemesController extends WP_REST_Controller {
	/**
	 * REST namespace for all plugin routes.
	 */
	private const ROUTE_NAMESPACE = 'wordavatars/v1';

	/**
	 * Constructor.
	 *
	 * @param Registry $registry Theme registry to expose.
	 */
	public function __construct( private readonly Registry $registry ) {
		$this->namespace = self::ROUTE_NAMESPACE;
		$this->rest_base = 'themes';
	}

	/**
	 * Registers the /themes routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/' . $this->rest_base,
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_theme_list' ],
					'permission_callback' => '__return_true',
				],
			]
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/' . $this->rest_base . '/(?P<slug>[a-z0-9-]+)',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_theme_data' ],
					'permission_callback' => '__return_true',
					'args'                => [
						'slug' => [
							'required' => true,
							'type'     => 'string',
						],
					],
				],
			]
		);
	}

	/**
	 * Lightweight list of available themes.
	 *
	 * @param WP_REST_Request $request Current request.
	 */
	public function get_theme_list( WP_REST_Request $request ): WP_REST_Response {
		$default_slug = $this->registry->default_slug();
		$themes       = array_values( $this->registry->all() );

		usort(
			$themes,
			static fn ( Theme $a, Theme $b ): int => (int) ( $b->slug() === $default_slug ) - (int) ( $a->slug() === $default_slug )
		);

		$items = array_map(
			static fn ( Theme $theme ): array => [
				'slug'        => $theme->slug(),
				'name'        => $theme->name(),
				'description' => $theme->description(),
			],
			$themes
		);

		return new WP_REST_Response( $items );
	}

	/**
	 * Full manifest for one theme, including inlined part SVG bodies.
	 *
	 * @param WP_REST_Request $request Current request.
	 */
	public function get_theme_data( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$slug  = $request->get_param( 'slug' );
		$theme = is_string( $slug ) ? $this->registry->get( $slug ) : null;

		if ( null === $theme ) {
			return new WP_Error( 'wordavatars_theme_not_found', __( 'Theme not found.', 'wordavatars' ), [ 'status' => 404 ] );
		}

		$parts = [];

		foreach ( $theme->parts() as $type => $meta ) {
			$values = [];

			foreach ( $theme->part_values( $type ) as $value ) {
				$values[ $value ] = (string) file_get_contents( $theme->part_svg_path( $type, $value ) );
			}

			$parts[ $type ] = [
				'label'        => $meta['label'],
				'elementId'    => $meta['elementId'],
				'reapplyColor' => $meta['reapplyColor'],
				'thumbnail'    => $meta['thumbnail'] ?? null,
				'values'       => $values,
			];
		}

		$svg_meta = $theme->svg_meta();

		return new WP_REST_Response(
			[
				'slug'        => $theme->slug(),
				'name'        => $theme->name(),
				'description' => $theme->description(),
				'svg'         => $svg_meta,
				'shellUrl'    => plugins_url( 'assets/themes/' . $theme->slug() . '/' . $svg_meta['shell'], WORDAVATARS_FILE ),
				'parts'       => $parts,
				'colors'      => $theme->colors(),
			]
		);
	}
}
