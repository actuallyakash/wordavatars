<?php
/**
 * Validates every theme shell and part SVG as strict XML, and checks that no
 * referenced id is defined in parts of two different part types.
 *
 * The customizer parses parts in XML mode, so one malformed file (e.g. an
 * unescaped apostrophe in an attribute) blanks the whole widget for anyone
 * whose avatar uses that part.
 *
 * Parts of different types end up in the same avatar SVG, so if two of them
 * define the same id, a `url(#id)` or `xlink:href="#id"` in one can resolve
 * to the other's element and draw the wrong shape.
 *
 * Usage: php bin/check-theme-svgs.php
 */

declare(strict_types=1);

$themes_dir = __DIR__ . '/../assets/themes';

// Same namespaces the shells declare; parts are fragments, so they need a root.
$wrap_open  = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">';
$wrap_close = '</svg>';

$files = array_merge(
	glob( $themes_dir . '/*/shell.svg' ) ?: [],
	glob( $themes_dir . '/*/parts/*/*.svg' ) ?: []
);

libxml_use_internal_errors( true );

$invalid = 0;

// Per theme: id => part type => the "type/file.svg" parts that define it.
$defined_ids = [];

// Per theme: ids that some part references.
$referenced_ids = [];

foreach ( $files as $file ) {
	$svg      = (string) file_get_contents( $file );
	$is_shell = 'shell.svg' === basename( $file );

	if ( ! $is_shell ) {
		$part_type = basename( dirname( $file ) );
		$theme     = basename( dirname( $file, 3 ) );

		preg_match_all( '/\\sid=[\'"]([^\'"]+)[\'"]/', $svg, $id_matches );
		preg_match_all( '/(?:url\\(|href=[\'"])#([^\'")]+)/', $svg, $ref_matches );

		foreach ( array_unique( $id_matches[1] ) as $id ) {
			$defined_ids[ $theme ][ $id ][ $part_type ][] = $part_type . '/' . basename( $file );
		}

		foreach ( $ref_matches[1] as $id ) {
			$referenced_ids[ $theme ][ $id ] = true;
		}
	}

	$document = new DOMDocument();

	libxml_clear_errors();
	$document->loadXML( $is_shell ? $svg : $wrap_open . $svg . $wrap_close );
	$errors = libxml_get_errors();

	if ( [] === $errors ) {
		continue;
	}

	++$invalid;
	fwrite( STDERR, 'Invalid: ' . substr( $file, strlen( $themes_dir ) + 1 ) . "\n" );

	foreach ( $errors as $error ) {
		fwrite( STDERR, '    line ' . $error->line . ': ' . trim( $error->message ) . "\n" );
	}
}

$id_clashes = 0;

foreach ( $defined_ids as $theme => $ids ) {
	foreach ( $ids as $id => $by_type ) {
		if ( count( $by_type ) < 2 || ! isset( $referenced_ids[ $theme ][ $id ] ) ) {
			continue;
		}

		++$id_clashes;
		fwrite( STDERR, "Id clash in {$theme}: '{$id}' is defined in " . implode( ', ', array_merge( ...array_values( $by_type ) ) ) . "\n" );
	}
}

if ( [] === $files ) {
	fwrite( STDERR, "No SVG files found under {$themes_dir}\n" );
	exit( 1 );
}

echo count( $files ) . ' SVG files checked, ' . $invalid . ' invalid, ' . $id_clashes . " id clashes.\n";

exit( $invalid > 0 || $id_clashes > 0 ? 1 : 0 );
