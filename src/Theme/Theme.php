<?php
/**
 * Value object over a single theme's theme.json manifest.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars\Theme;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wraps a decoded theme.json and exposes typed accessors over it.
 *
 * The manifest is trusted, plugin-shipped data — accessors normalize
 * missing keys to safe empty values rather than validating exhaustively.
 */
final class Theme {
	/**
	 * Constructor.
	 *
	 * @param string               $slug Theme slug (directory name).
	 * @param array<string, mixed> $data Decoded theme.json contents.
	 * @param string               $dir  Absolute path to the theme directory.
	 */
	private function __construct(
		private readonly string $slug,
		private readonly array $data,
		private readonly string $dir
	) {
	}

	/**
	 * Builds a Theme from a directory containing a theme.json file.
	 *
	 * Decoding runs with JSON_THROW_ON_ERROR, so invalid JSON raises a
	 * JsonException before the shape check below.
	 *
	 * @param string $slug Theme slug (directory name).
	 * @param string $dir  Absolute path to the theme directory.
	 *
	 * @throws RuntimeException If theme.json does not decode to an object.
	 */
	public static function from_json( string $slug, string $dir ): self {
		$data = json_decode( (string) file_get_contents( $dir . '/theme.json' ), true, 512, JSON_THROW_ON_ERROR );

		if ( ! is_array( $data ) ) {
			throw new RuntimeException( esc_html( sprintf( 'theme.json for "%s" must decode to an object.', $slug ) ) );
		}

		/**
		 * Keys are strings by construction of theme.json.
		 *
		 * @var array<string, mixed> $data
		 */
		return new self( $slug, $data, $dir );
	}

	/**
	 * Theme slug (directory name).
	 */
	public function slug(): string {
		return $this->slug;
	}

	/**
	 * Human-readable theme name.
	 */
	public function name(): string {
		$name = $this->data['name'] ?? '';

		return is_string( $name ) ? $name : '';
	}

	/**
	 * Short theme description.
	 */
	public function description(): string {
		$description = $this->data['description'] ?? '';

		return is_string( $description ) ? $description : '';
	}

	/**
	 * SVG canvas metadata.
	 *
	 * @return array{width: int, height: int, viewBox: string, shell: string}
	 */
	public function svg_meta(): array {
		/**
		 * Trusted plugin-shipped manifest shape.
		 *
		 * @var array{width: int, height: int, viewBox: string, shell: string} $svg
		 */
		$svg = $this->data['svg'] ?? [
			'width'   => 0,
			'height'  => 0,
			'viewBox' => '',
			'shell'   => '',
		];

		return $svg;
	}

	/**
	 * Part definitions keyed by part type.
	 *
	 * @return array<string, array{label: string, elementId: string, reapplyColor: string|null, thumbnail?: string}>
	 */
	public function parts(): array {
		/**
		 * Trusted plugin-shipped manifest shape.
		 *
		 * @var array<string, array{label: string, elementId: string, reapplyColor: string|null, thumbnail?: string}> $parts
		 */
		$parts = $this->data['parts'] ?? [];

		return $parts;
	}

	/**
	 * Part type keys, in manifest order.
	 *
	 * @return list<string>
	 */
	public function part_types(): array {
		return array_keys( $this->parts() );
	}

	/**
	 * Whether the theme declares a given part type.
	 *
	 * @param string $type Part type key.
	 */
	public function has_part_type( string $type ): bool {
		return array_key_exists( $type, $this->parts() );
	}

	/**
	 * Color definitions keyed by color key.
	 *
	 * @return array<string, array{label: string, default: string, swatches: array<int, array<int, string>>}>
	 */
	public function colors(): array {
		/**
		 * Trusted plugin-shipped manifest shape.
		 *
		 * @var array<string, array{label: string, default: string, swatches: array<int, array<int, string>>}> $colors
		 */
		$colors = $this->data['colors'] ?? [];

		return $colors;
	}

	/**
	 * Whether the theme declares a given color key.
	 *
	 * @param string $key Color key.
	 */
	public function has_color( string $key ): bool {
		return array_key_exists( $key, $this->colors() );
	}

	/**
	 * Default hex value for a color key.
	 *
	 * @param string $key Color key.
	 */
	public function default_color( string $key ): string {
		$colors = $this->colors();

		return $colors[ $key ]['default'] ?? '';
	}

	/**
	 * Absolute path to the theme's shell SVG.
	 */
	public function shell_path(): string {
		return $this->dir . '/' . $this->svg_meta()['shell'];
	}

	/**
	 * Absolute path to one part option's SVG snippet.
	 *
	 * @param string $type  Part type key.
	 * @param string $value Part option key.
	 */
	public function part_svg_path( string $type, string $value ): string {
		return $this->dir . '/parts/' . $type . '/' . $value . '.svg';
	}

	/**
	 * Whether a part option exists for a part type.
	 *
	 * @param string $type  Part type key.
	 * @param string $value Part option key.
	 */
	public function has_part_value( string $type, string $value ): bool {
		return file_exists( $this->part_svg_path( $type, $value ) );
	}

	/**
	 * Sorted option keys available for a part type.
	 *
	 * @param string $type Part type key.
	 *
	 * @return list<string>
	 */
	public function part_values( string $type ): array {
		$dir = $this->dir . '/parts/' . $type;

		if ( ! is_dir( $dir ) ) {
			return [];
		}

		$files = glob( $dir . '/*.svg' ) ?: [];
		sort( $files );

		return array_map(
			static fn ( string $file ): string => basename( $file, '.svg' ),
			$files
		);
	}
}
