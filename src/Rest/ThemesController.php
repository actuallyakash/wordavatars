<?php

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

final class ThemesController extends WP_REST_Controller {
	public function __construct( private readonly Registry $registry ) {
		$this->namespace = 'wordavatars/v1';
		$this->rest_base = 'themes';
	}

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_items' ],
					'permission_callback' => '__return_true',
				],
			]
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<slug>[a-z0-9-]+)',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_item' ],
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

	public function get_items( WP_REST_Request $request ): WP_REST_Response {
		$items = array_map(
			static fn ( Theme $theme ): array => [
				'slug'        => $theme->slug(),
				'name'        => $theme->name(),
				'description' => $theme->description(),
			],
			array_values( $this->registry->all() )
		);

		return new WP_REST_Response( $items );
	}

	public function get_item( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$theme = $this->registry->get( (string) $request->get_param( 'slug' ) );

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
