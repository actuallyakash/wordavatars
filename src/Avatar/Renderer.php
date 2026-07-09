<?php

declare(strict_types=1);

namespace WordAvatars\Avatar;

use WordAvatars\Theme\Registry;
use WP_Comment;
use WP_User;

use function WordAvatars\Endpoint\encode_email_token;
use function WordAvatars\Endpoint\svg_endpoint_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Renderer {
	public function __construct( private readonly Registry $registry ) {
	}

	public function register(): void {
		add_filter( 'pre_get_avatar', [ $this, 'filter_avatar_html' ], 10, 3 );
		add_filter( 'get_avatar_url', [ $this, 'filter_avatar_url' ], 10, 3 );
	}

	public function filter_avatar_html( string $avatar, mixed $id_or_email, array $args ): string {
		$url = $this->resolve_url( $id_or_email );

		if ( null === $url ) {
			return $avatar;
		}

		$size  = (int) ( $args['size'] ?? 96 );
		$alt   = esc_attr( (string) ( $args['alt'] ?? '' ) );
		$class = implode( ' ', array_merge( [ 'avatar', 'wordavatars-avatar' ], (array) ( $args['class'] ?? [] ) ) );

		return sprintf(
			'<img alt="%s" src="%s" class="%s" height="%d" width="%d" loading="lazy" decoding="async" />',
			$alt,
			esc_url( $url ),
			esc_attr( $class ),
			$size,
			$size
		);
	}

	public function filter_avatar_url( string $url, mixed $id_or_email, array $args ): string {
		return $this->resolve_url( $id_or_email ) ?? $url;
	}

	private function resolve_url( mixed $id_or_email ): ?string {
		[ $user_id, $email ] = $this->resolve_identity( $id_or_email );

		if ( null !== $user_id ) {
			$raw = get_user_meta( $user_id, '_wordavatars_config', true );

			if ( is_string( $raw ) && '' !== $raw ) {
				$decoded = json_decode( $raw, true );

				if ( is_array( $decoded ) ) {
					return svg_endpoint_url( 'u' . $user_id, $decoded );
				}
			}
		}

		if ( null === $email || ! is_email( $email ) ) {
			return null;
		}

		$theme = $this->registry->get( $this->registry->default_slug() );

		if ( null === $theme ) {
			return null;
		}

		$config = generate_identicon_config( $theme, $email );

		return svg_endpoint_url( encode_email_token( $email ), $config );
	}

	/** @return array{0: int|null, 1: string|null} */
	private function resolve_identity( mixed $id_or_email ): array {
		if ( $id_or_email instanceof WP_User ) {
			return [ $id_or_email->ID, $id_or_email->user_email ];
		}

		if ( $id_or_email instanceof WP_Comment ) {
			$user_id = (int) $id_or_email->user_id;

			return [ $user_id > 0 ? $user_id : null, $id_or_email->comment_author_email ];
		}

		if ( is_numeric( $id_or_email ) ) {
			$user = get_user_by( 'id', (int) $id_or_email );

			return $user ? [ $user->ID, $user->user_email ] : [ null, null ];
		}

		if ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
			$user = get_user_by( 'email', $id_or_email );

			return $user ? [ $user->ID, $user->user_email ] : [ null, $id_or_email ];
		}

		return [ null, null ];
	}
}
