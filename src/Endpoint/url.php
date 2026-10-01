<?php
/**
 * Avatar endpoint URL and token helpers.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars\Endpoint;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Short content hash of an avatar config, used as the URL cache-buster.
 *
 * @param array<string, mixed> $config Avatar config.
 */
function config_hash( array $config ): string {
	return substr( md5( (string) wp_json_encode( $config ) ), 0, 10 );
}

/**
 * Public URL of the SVG endpoint for a token + config pair.
 *
 * Emits a pretty URL when permalinks are enabled, a query-arg URL otherwise.
 *
 * @param string               $token  Endpoint token (u<id> or e<encrypted-email>).
 * @param array<string, mixed> $config Avatar config, hashed into the URL.
 */
function svg_endpoint_url( string $token, array $config ): string {
	$hash = config_hash( $config );

	$permalink_structure = get_option( 'permalink_structure' );

	if ( is_string( $permalink_structure ) && '' !== $permalink_structure ) {
		return home_url( "/wordavatars/{$token}/{$hash}.svg" );
	}

	return add_query_arg(
		[
			'wordavatars'      => $token,
			'wordavatars_hash' => $hash,
		],
		home_url( '/' )
	);
}

/**
 * Endpoint token for the shared default avatar.
 */
const DEFAULT_AVATAR_TOKEN = 'd';

/**
 * Site-derived secret key for email token encryption.
 */
function email_token_key(): string {
	return substr( hash( 'sha256', wp_salt( 'auth' ), true ), 0, SODIUM_CRYPTO_SECRETBOX_KEYBYTES );
}

/**
 * Deterministic per-email nonce, so the same email always encrypts to
 * the same token and avatar URLs stay stable and cacheable.
 *
 * @param string $email Normalized email address.
 */
function email_token_nonce( string $email ): string {
	return substr( hash_hmac( 'sha256', $email, email_token_key(), true ), 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
}

/**
 * Encrypts an email address into an opaque, URL-safe endpoint token.
 *
 * Only this site (holding its salts) can decrypt the token back — the
 * email is never exposed in page markup or URLs.
 *
 * @param string $email Email address to encode.
 */
function encode_email_token( string $email ): string {
	$email  = strtolower( trim( $email ) );
	$key    = email_token_key();
	$nonce  = email_token_nonce( $email );
	$cipher = sodium_crypto_secretbox( $email, $nonce, $key );

	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- URL-safe transport encoding of encrypted bytes, not code obfuscation.
	return 'e' . rtrim( strtr( base64_encode( $nonce . $cipher ), '+/', '-_' ), '=' );
}

/**
 * Decrypts an endpoint token back to its email address.
 *
 * @param string $token Token from the request URL.
 *
 * @return string|null The email, or null when the token is malformed or forged.
 */
function decode_email_token( string $token ): ?string {
	if ( ! str_starts_with( $token, 'e' ) ) {
		return null;
	}

	$encoded = substr( $token, 1 );
	$padded  = $encoded . str_repeat( '=', ( 4 - strlen( $encoded ) % 4 ) % 4 );
	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Reversing the token's transport encoding, not deobfuscating code.
	$raw = base64_decode( strtr( $padded, '-_', '+/' ), true );

	if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES ) {
		return null;
	}

	$nonce  = substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	$cipher = substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	$email  = sodium_crypto_secretbox_open( $cipher, $nonce, email_token_key() );

	return false === $email ? null : $email;
}
