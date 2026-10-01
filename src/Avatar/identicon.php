<?php
/**
 * Deterministic identicon config generation.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars\Avatar;

use WordAvatars\Theme\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Derives a deterministic avatar config from an email address.
 *
 * The same email always produces the same config: hash bytes index into
 * the theme's part options and color swatches. Nothing is stored.
 *
 * @param Theme  $theme Theme whose parts and swatches seed the config.
 * @param string $email Email address to derive from.
 *
 * @return array{version: int, theme: string, parts: array<string, string>, colors: array<string, string>}
 */
function generate_identicon_config( Theme $theme, string $email ): array {
	$hash  = md5( strtolower( trim( $email ) ) );
	$bytes = array_map(
		static fn ( string $pair ): int => (int) hexdec( $pair ),
		str_split( $hash, 2 )
	);

	$i     = 0;
	$parts = [];

	foreach ( $theme->part_types() as $type ) {
		$values = $theme->part_values( $type );

		if ( [] === $values ) {
			continue;
		}

		$byte           = $bytes[ $i % count( $bytes ) ];
		$parts[ $type ] = $values[ $byte % count( $values ) ];
		++$i;
	}

	$colors = [];

	foreach ( $theme->colors() as $key => $meta ) {
		$swatches = array_merge( ...$meta['swatches'] );

		if ( [] === $swatches ) {
			continue;
		}

		$byte           = $bytes[ $i % count( $bytes ) ];
		$colors[ $key ] = $swatches[ $byte % count( $swatches ) ];
		++$i;
	}

	return [
		'version' => WORDAVATARS_SCHEMA_VERSION,
		'theme'   => $theme->slug(),
		'parts'   => $parts,
		'colors'  => $colors,
	];
}

/**
 * Shared avatar for visitors with no email address. Everyone without one
 * gets the same avatar.
 *
 * @param Theme $theme Theme whose parts and swatches seed the config.
 *
 * @return array{version: int, theme: string, parts: array<string, string>, colors: array<string, string>}
 */
function default_avatar_config( Theme $theme ): array {
	return generate_identicon_config( $theme, '' );
}
