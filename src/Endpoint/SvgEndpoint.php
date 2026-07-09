<?php

declare(strict_types=1);

namespace WordAvatars\Endpoint;

use WordAvatars\Theme\Registry;

use function WordAvatars\Avatar\compose_svg;
use function WordAvatars\Avatar\generate_identicon_config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SvgEndpoint {
	public function __construct( private readonly Registry $registry ) {
	}

	public function register(): void {
		add_action( 'init', [ $this, 'add_rewrite_rule' ] );
		add_filter( 'query_vars', [ $this, 'add_query_vars' ] );
		add_action( 'template_redirect', [ $this, 'maybe_serve' ] );
	}

	public function add_rewrite_rule(): void {
		add_rewrite_rule(
			'^wordavatars/([a-zA-Z0-9_-]+)/([a-f0-9]{10})\.svg$',
			'index.php?wordavatars=$matches[1]&wordavatars_hash=$matches[2]',
			'top'
		);
	}

	/**
	 * @param list<string> $vars
	 * @return list<string>
	 */
	public function add_query_vars( array $vars ): array {
		$vars[] = 'wordavatars';
		$vars[] = 'wordavatars_hash';

		return $vars;
	}

	public function maybe_serve(): void {
		$token = (string) get_query_var( 'wordavatars' );

		if ( '' === $token ) {
			return;
		}

		$hash = (string) get_query_var( 'wordavatars_hash' );

		$config = $this->resolve_config( $token );

		if ( null === $config || $hash !== config_hash( $config ) ) {
			status_header( 404 );
			exit;
		}

		$theme = $this->registry->get( $config['theme'] ) ?? $this->registry->get( $this->registry->default_slug() );

		if ( null === $theme ) {
			status_header( 404 );
			exit;
		}

		$cache_key = 'wordavatars:svg:' . $token . ':' . $hash;
		$svg       = wp_cache_get( $cache_key, 'wordavatars' );

		if ( false === $svg ) {
			$svg = compose_svg( $theme, $config );
			wp_cache_set( $cache_key, $svg, 'wordavatars', DAY_IN_SECONDS );
		}

		header( 'Content-Type: image/svg+xml' );
		header( 'Cache-Control: public, max-age=31536000, immutable' );
		echo $svg;
		exit;
	}

	private function resolve_config( string $token ): ?array {
		if ( str_starts_with( $token, 'u' ) ) {
			$user_id = (int) substr( $token, 1 );
			$raw     = get_user_meta( $user_id, '_wordavatars_config', true );
			$decoded = ( is_string( $raw ) && '' !== $raw ) ? json_decode( $raw, true ) : null;

			return is_array( $decoded ) ? $decoded : null;
		}

		if ( str_starts_with( $token, 'e' ) ) {
			$email = decode_email_token( $token );

			if ( null === $email ) {
				return null;
			}

			$theme = $this->registry->get( $this->registry->default_slug() );

			return null === $theme ? null : generate_identicon_config( $theme, $email );
		}

		return null;
	}
}
