<?php
/**
 * Server-side SVG composition.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars\Avatar;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use WordAvatars\Theme\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Composes a full avatar SVG from a theme shell, part snippets, and colors.
 *
 * @param Theme                $theme  Theme providing the shell and parts.
 * @param array<string, mixed> $config Avatar config (theme, parts, colors).
 */
function compose_svg( Theme $theme, array $config ): string {
	$config_parts  = isset( $config['parts'] ) && is_array( $config['parts'] ) ? $config['parts'] : [];
	$config_colors = isset( $config['colors'] ) && is_array( $config['colors'] ) ? $config['colors'] : [];

	$dom                     = new DOMDocument();
	$dom->preserveWhiteSpace = false;
	$dom->loadXML( (string) file_get_contents( $theme->shell_path() ), LIBXML_NOERROR );

	$root = $dom->documentElement;

	if ( ! $root instanceof DOMElement ) {
		return '';
	}

	$xpath = new DOMXPath( $dom );

	foreach ( $theme->parts() as $type => $meta ) {
		$value = $config_parts[ $type ] ?? null;

		if ( ! is_string( $value ) || ! $theme->has_part_value( $type, $value ) ) {
			continue;
		}

		$matches = $xpath->query( sprintf( "//*[@id='%s']", $meta['elementId'] ) );
		$target  = false === $matches ? null : $matches->item( 0 );

		if ( ! $target instanceof DOMElement ) {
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

		$snippet_root = $snippet->documentElement;

		if ( ! $snippet_root instanceof DOMElement ) {
			continue;
		}

		foreach ( $snippet_root->childNodes as $child ) {
			$target->appendChild( $dom->importNode( $child, true ) );
		}

		$color_key = $meta['reapplyColor'];

		if ( null !== $color_key ) {
			$color_value = $config_colors[ $color_key ] ?? null;

			if ( is_string( $color_value ) ) {
				apply_fill_by_class( $xpath, $target, $color_key, $color_value );
			}
		}
	}

	foreach ( $theme->colors() as $color_key => $meta ) {
		$value = $config_colors[ $color_key ] ?? null;

		if ( ! is_string( $value ) ) {
			$value = $meta['default'];
		}

		apply_fill_by_class( $xpath, $root, $color_key, $value );
	}

	return (string) $dom->saveXML( $root );
}

/**
 * Sets the fill attribute on every element carrying a given class.
 *
 * @param DOMXPath $xpath      XPath helper bound to the target document.
 * @param DOMNode  $context    Node to search within.
 * @param string   $class_name Class name identifying color targets.
 * @param string   $color      Hex color to apply.
 */
function apply_fill_by_class( DOMXPath $xpath, DOMNode $context, string $class_name, string $color ): void {
	$nodes = $xpath->query(
		sprintf( ".//*[contains(concat(' ', normalize-space(@class), ' '), ' %s ')]", $class_name ),
		$context
	);

	if ( false === $nodes ) {
		return;
	}

	foreach ( $nodes as $node ) {
		if ( $node instanceof DOMElement ) {
			$node->setAttribute( 'fill', $color );
		}
	}
}
