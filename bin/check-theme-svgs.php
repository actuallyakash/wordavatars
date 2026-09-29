<?php
/**
 * Validates every theme shell and part SVG as strict XML.
 *
 * The customizer parses parts in XML mode, so one malformed file (e.g. an
 * unescaped apostrophe in an attribute) blanks the whole widget for anyone
 * whose avatar uses that part.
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

foreach ( $files as $file ) {
	$svg      = (string) file_get_contents( $file );
	$is_shell = 'shell.svg' === basename( $file );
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

if ( [] === $files ) {
	fwrite( STDERR, "No SVG files found under {$themes_dir}\n" );
	exit( 1 );
}

echo count( $files ) . ' SVG files checked, ' . $invalid . " invalid.\n";

exit( $invalid > 0 ? 1 : 0 );
