<?php

declare(strict_types=1);

namespace WordAvatars\Endpoint;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function config_hash( array $config ): string {
	return substr( md5( (string) wp_json_encode( $config ) ), 0, 10 );
}

function svg_endpoint_url( string $token, array $config ): string {
	$hash = config_hash( $config );

	if ( '' !== (string) get_option( 'permalink_structure' ) ) {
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

function email_token_key(): string {
	return substr( hash( 'sha256', wp_salt( 'auth' ), true ), 0, SODIUM_CRYPTO_SECRETBOX_KEYBYTES );
}

function email_token_nonce( string $email ): string {
	return substr( hash_hmac( 'sha256', $email, email_token_key(), true ), 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
}

function encode_email_token( string $email ): string {
	$email  = strtolower( trim( $email ) );
	$key    = email_token_key();
	$nonce  = email_token_nonce( $email );
	$cipher = sodium_crypto_secretbox( $email, $nonce, $key );

	return 'e' . rtrim( strtr( base64_encode( $nonce . $cipher ), '+/', '-_' ), '=' );
}

function decode_email_token( string $token ): ?string {
	if ( ! str_starts_with( $token, 'e' ) ) {
		return null;
	}

	$encoded = substr( $token, 1 );
	$padded  = $encoded . str_repeat( '=', ( 4 - strlen( $encoded ) % 4 ) % 4 );
	$raw     = base64_decode( strtr( $padded, '-_', '+/' ), true );

	if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES ) {
		return null;
	}

	$nonce  = substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	$cipher = substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	$email  = sodium_crypto_secretbox_open( $cipher, $nonce, email_token_key() );

	return false === $email ? null : $email;
}
