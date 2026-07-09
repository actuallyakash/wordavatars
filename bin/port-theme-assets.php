<?php
/**
 * One-time build script: converts avataaars-generator's per-part-type JSON
 * bundles into individual SVG files under assets/themes/<slug>/parts/.
 *
 * Usage: php bin/port-theme-assets.php <source-theme-dir> <slug>
 */

declare(strict_types=1);

[ , $sourceDir, $slug ] = $argv;

$sourceDir = rtrim( $sourceDir, '/' );
$destDir   = __DIR__ . '/../assets/themes/' . $slug;

$theme = json_decode( (string) file_get_contents( $sourceDir . '/theme.json' ), true, 512, JSON_THROW_ON_ERROR );

if ( ! is_dir( $destDir ) ) {
	mkdir( $destDir, 0755, true );
}

copy( $sourceDir . '/theme.json', $destDir . '/theme.json' );
copy( $sourceDir . '/' . $theme['svg']['shell'], $destDir . '/' . $theme['svg']['shell'] );

foreach ( array_keys( $theme['parts'] ) as $partType ) {
	$jsonPath = $sourceDir . '/json/' . $partType . '.json';

	if ( ! file_exists( $jsonPath ) ) {
		fwrite( STDERR, "Missing part file: {$jsonPath}\n" );
		exit( 1 );
	}

	$bundle  = json_decode( (string) file_get_contents( $jsonPath ), true, 512, JSON_THROW_ON_ERROR );
	$options = $bundle[ $partType ] ?? null;

	if ( ! is_array( $options ) ) {
		fwrite( STDERR, "Unexpected shape in {$jsonPath}: missing top-level '{$partType}' key\n" );
		exit( 1 );
	}

	$partDir = $destDir . '/parts/' . $partType;
	if ( ! is_dir( $partDir ) ) {
		mkdir( $partDir, 0755, true );
	}

	foreach ( $options as $optionKey => $svg ) {
		$safeKey = preg_replace( '/[^a-z0-9\-]/', '', strtolower( (string) $optionKey ) );
		file_put_contents( $partDir . '/' . $safeKey . '.svg', $svg );
	}

	printf( "Wrote %d files for part '%s'\n", count( $options ), $partType );
}

echo "Done.\n";
