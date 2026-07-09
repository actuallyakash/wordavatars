<?php

declare(strict_types=1);

namespace WordAvatars\Avatar;

use DOMDocument;
use DOMNode;
use DOMXPath;
use WordAvatars\Theme\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function compose_svg( Theme $theme, array $config ): string {
	$dom                     = new DOMDocument();
	$dom->preserveWhiteSpace = false;
	$dom->loadXML( (string) file_get_contents( $theme->shell_path() ), LIBXML_NOERROR );

	$xpath = new DOMXPath( $dom );

	foreach ( $theme->parts() as $type => $meta ) {
		$value = $config['parts'][ $type ] ?? null;

		if ( null === $value || ! $theme->has_part_value( $type, $value ) ) {
			continue;
		}

		$target = $xpath->query( sprintf( "//*[@id='%s']", $meta['elementId'] ) )->item( 0 );

		if ( null === $target ) {
			continue;
		}

		while ( $target->firstChild ) {
			$target->removeChild( $target->firstChild );
		}

		$snippet = new DOMDocument();
		$snippet->loadXML(
			'<root xmlns="http://www.w3.org/2000/svg">' . file_get_contents( $theme->part_svg_path( $type, $value ) ) . '</root>',
			LIBXML_NOERROR
		);

		foreach ( $snippet->documentElement->childNodes as $child ) {
			$target->appendChild( $dom->importNode( $child, true ) );
		}

		$color_key = $meta['reapplyColor'] ?? null;

		if ( null !== $color_key && isset( $config['colors'][ $color_key ] ) ) {
			apply_fill_by_class( $xpath, $target, $color_key, $config['colors'][ $color_key ] );
		}
	}

	foreach ( $theme->colors() as $color_key => $meta ) {
		$value = $config['colors'][ $color_key ] ?? $meta['default'];
		apply_fill_by_class( $xpath, $dom->documentElement, $color_key, $value );
	}

	return (string) $dom->saveXML( $dom->documentElement );
}

function apply_fill_by_class( DOMXPath $xpath, DOMNode $context, string $class, string $color ): void {
	$nodes = $xpath->query(
		sprintf( ".//*[contains(concat(' ', normalize-space(@class), ' '), ' %s ')]", $class ),
		$context
	);

	foreach ( $nodes as $node ) {
		$node->setAttribute( 'fill', $color );
	}
}
