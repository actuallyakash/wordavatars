<?php
/**
 * Public SVG avatar endpoint.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars\Endpoint;

use WordAvatars\Theme\Registry;

use function WordAvatars\Avatar\compose_svg;
use function WordAvatars\Avatar\default_avatar_config;
use function WordAvatars\Avatar\generate_identicon_config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Serves composed avatar SVGs at /wordavatars/<token>/<hash>.svg, with a
 * query-arg fallback for sites without pretty permalinks.
 */
final class SvgEndpoint {
	/**
	 * Pretty-URL pattern for avatar requests.
	 */
	public const REWRITE_REGEX = '^wordavatars/([a-zA-Z0-9_-]+)/([a-f0-9]{10})\.svg$';

	/**
	 * Constructor.
	 *
	 * @param Registry $registry Theme registry for composition.
	 */
	public function __construct( private readonly Registry $registry ) {
	}

	/**
	 * Registers the rewrite rule, query vars, and request handler.
	 */
	public function register(): void {
		add_action( 'init', [ $this, 'add_rewrite_rule' ] );
		add_filter( 'query_vars', [ $this, 'add_query_vars' ] );
		add_action( 'template_redirect', [ $this, 'maybe_serve' ] );
		add_filter( 'redirect_canonical', [ $this, 'skip_canonical_redirect' ] );
	}

	/**
	 * Stops WordPress adding a trailing slash to avatar URLs, which cost every
	 * avatar an extra 301 round trip before the image was served.
	 *
	 * @param mixed $redirect_url Canonical URL WordPress wants to redirect to. Typed loosely
	 *                            because other plugins' filters run first and may return anything.
	 */
	public function skip_canonical_redirect( mixed $redirect_url ): mixed {
		$token = get_query_var( 'wordavatars' );

		return is_string( $token ) && '' !== $token ? false : $redirect_url;
	}

	/**
	 * Maps the pretty URL shape onto the endpoint query vars.
	 */
	public function add_rewrite_rule(): void {
		add_rewrite_rule(
			self::REWRITE_REGEX,
			'index.php?wordavatars=$matches[1]&wordavatars_hash=$matches[2]',
			'top'
		);
	}

	/**
	 * Registers the endpoint query vars.
	 *
	 * @param string[] $vars Public query vars.
	 *
	 * @return string[]
	 */
	public function add_query_vars( array $vars ): array {
		$vars[] = 'wordavatars';
		$vars[] = 'wordavatars_hash';

		return $vars;
	}

	/**
	 * Serves the composed SVG when the request targets this endpoint.
	 */
	public function maybe_serve(): void {
		$token = get_query_var( 'wordavatars' );

		if ( ! is_string( $token ) || '' === $token ) {
			return;
		}

		$hash = get_query_var( 'wordavatars_hash' );
		$hash = is_string( $hash ) ? $hash : '';

		$config = $this->resolve_config( $token );

		if ( null === $config || config_hash( $config ) !== $hash ) {
			status_header( 404 );
			exit;
		}

		$theme_slug = $config['theme'] ?? null;
		$theme      = is_string( $theme_slug ) ? $this->registry->get( $theme_slug ) : null;
		$theme    ??= $this->registry->get( $this->registry->default_slug() );

		if ( null === $theme ) {
			status_header( 404 );
			exit;
		}

		$cache_key = 'wordavatars:svg:' . $token . ':' . $hash;
		$svg       = wp_cache_get( $cache_key, 'wordavatars' );

		if ( ! is_string( $svg ) ) {
			$svg = compose_svg( $theme, $config );
			wp_cache_set( $cache_key, $svg, 'wordavatars', DAY_IN_SECONDS );
		}

		// Hash of the content, not the config: a plugin update can change the
		// drawing for an unchanged config, and that must not answer 304.
		$etag = '"' . substr( md5( $svg ), 0, 16 ) . '"';

		header( 'Cache-Control: public, max-age=31536000, immutable' );
		header( 'ETag: ' . $etag );

		if ( $this->client_has( $etag ) ) {
			status_header( 304 );
			exit;
		}

		header( 'Content-Type: image/svg+xml' );
		echo $svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Serving a composed SVG image response, not HTML page output.
		exit;
	}

	/**
	 * Whether the request's If-None-Match header already names this version.
	 *
	 * @param string $etag Quoted ETag of the current response.
	 */
	private function client_has( string $etag ): bool {
		if ( ! isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) ) {
			return false;
		}

		$header = sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_IF_NONE_MATCH'] ) );

		// The header may list several tags, mark them weak (W/), or be "*".
		foreach ( explode( ',', $header ) as $candidate ) {
			$candidate = trim( $candidate );

			if ( '*' === $candidate || preg_replace( '#^W/#', '', $candidate ) === $etag ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Resolves an endpoint token to an avatar config.
	 *
	 * @param string $token Endpoint token (u<id> or e<encrypted-email>).
	 *
	 * @return array<string, mixed>|null
	 */
	private function resolve_config( string $token ): ?array {
		$theme = $this->registry->get( $this->registry->default_slug() );

		if ( null === $theme ) {
			return null;
		}

		if ( DEFAULT_AVATAR_TOKEN === $token ) {
			return default_avatar_config( $theme );
		}

		if ( str_starts_with( $token, 'u' ) ) {
			$user = get_userdata( (int) substr( $token, 1 ) );

			if ( false === $user ) {
				return null;
			}

			$raw     = get_user_meta( $user->ID, '_wordavatars_config', true );
			$decoded = ( is_string( $raw ) && '' !== $raw ) ? json_decode( $raw, true ) : null;

			if ( ! is_array( $decoded ) ) {
				return generate_identicon_config( $theme, $user->user_email );
			}

			/**
			 * Config keys are strings by construction (validated on save).
			 *
			 * @var array<string, mixed> $decoded
			 */
			return $decoded;
		}

		$email = decode_email_token( $token );

		return null === $email ? null : generate_identicon_config( $theme, $email );
	}
}
