<?php
/**
 * Gravatar-replacing avatar filters.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars\Avatar;

use WordAvatars\Theme\Registry;
use WP_Comment;
use WP_User;

use function WordAvatars\Endpoint\encode_email_token;
use function WordAvatars\Endpoint\svg_endpoint_url;

use const WordAvatars\Endpoint\DEFAULT_AVATAR_TOKEN;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks pre_get_avatar and get_avatar_url so every avatar WordPress
 * renders resolves through WordAvatars instead of Gravatar.
 */
final class Renderer {
	/**
	 * Constructor.
	 *
	 * @param Registry $registry Theme registry for identicon generation.
	 */
	public function __construct( private readonly Registry $registry ) {
	}

	/**
	 * Registers the avatar filters.
	 */
	public function register(): void {
		add_filter( 'pre_get_avatar', [ $this, 'filter_avatar_html' ], 10, 3 );
		add_filter( 'get_avatar_url', [ $this, 'filter_avatar_url' ], 10, 2 );
	}

	/**
	 * Short-circuits get_avatar() with a WordAvatars <img> tag.
	 *
	 * @param string|null          $avatar      Avatar HTML from earlier filters. WordPress core passes
	 *                                          null by default — pre_get_avatar has no prior value until
	 *                                          another plugin short-circuits it first.
	 * @param mixed                $id_or_email User identifier WordPress passed in.
	 * @param array<string, mixed> $args        Avatar display arguments.
	 */
	public function filter_avatar_html( ?string $avatar, mixed $id_or_email, array $args ): ?string {
		$url = $this->resolve_url( $id_or_email );

		if ( null === $url ) {
			return $avatar;
		}

		$size = $args['size'] ?? 96;
		$size = is_numeric( $size ) ? (int) $size : 96;

		$alt = $args['alt'] ?? '';
		$alt = is_string( $alt ) ? $alt : '';

		$extra_classes = $args['class'] ?? [];

		if ( is_string( $extra_classes ) ) {
			$extra_classes = explode( ' ', $extra_classes );
		}

		$classes = [ 'avatar', 'wordavatars-avatar' ];

		if ( is_array( $extra_classes ) ) {
			foreach ( $extra_classes as $extra_class ) {
				if ( is_string( $extra_class ) ) {
					$classes[] = $extra_class;
				}
			}
		}

		return sprintf(
			'<img alt="%s" src="%s" class="%s" height="%d" width="%d" loading="lazy" decoding="async" />',
			esc_attr( $alt ),
			esc_url( $url ),
			esc_attr( implode( ' ', $classes ) ),
			$size,
			$size
		);
	}

	/**
	 * Replaces Gravatar URLs with WordAvatars endpoint URLs.
	 *
	 * @param string $url         Avatar URL from earlier filters.
	 * @param mixed  $id_or_email User identifier WordPress passed in.
	 */
	public function filter_avatar_url( string $url, mixed $id_or_email ): string {
		return $this->resolve_url( $id_or_email ) ?? $url;
	}

	/**
	 * Resolves the WordAvatars URL for a user identifier, or null when
	 * no avatar can be produced (no resolvable email).
	 *
	 * @param mixed $id_or_email User identifier WordPress passed in.
	 */
	private function resolve_url( mixed $id_or_email ): ?string {
		[ $user_id, $email ] = $this->resolve_identity( $id_or_email );

		$theme = $this->registry->get( $this->registry->default_slug() );

		if ( null === $theme ) {
			return null;
		}

		$user = null !== $user_id ? get_userdata( $user_id ) : false;

		if ( false !== $user ) {
			$raw     = get_user_meta( $user->ID, '_wordavatars_config', true );
			$decoded = ( is_string( $raw ) && '' !== $raw ) ? json_decode( $raw, true ) : null;

			// Without a saved design the endpoint derives the identicon from the
			// account's email server-side, so no encrypted token is needed.
			$config = is_array( $decoded ) ? $decoded : generate_identicon_config( $theme, $user->user_email );

			return svg_endpoint_url( 'u' . $user->ID, $config );
		}

		if ( null !== $email && is_email( $email ) ) {
			return svg_endpoint_url( encode_email_token( $email ), generate_identicon_config( $theme, $email ) );
		}

		return svg_endpoint_url( DEFAULT_AVATAR_TOKEN, default_avatar_config( $theme ) );
	}

	/**
	 * Normalizes the many identifier shapes get_avatar() accepts into
	 * a user ID and email pair.
	 *
	 * @param mixed $id_or_email User ID, email, WP_User, or WP_Comment.
	 *
	 * @return array{0: int|null, 1: string|null}
	 */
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
