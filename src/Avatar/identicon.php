<?php

declare(strict_types=1);

namespace WordAvatars\Avatar;

use WordAvatars\Theme\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function generate_identicon_config( Theme $theme, string $email ): array {
	$hash  = md5( strtolower( trim( $email ) ) );
	$bytes = array_map( 'hexdec', str_split( $hash, 2 ) );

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
		$swatches       = array_merge( ...$meta['swatches'] );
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
