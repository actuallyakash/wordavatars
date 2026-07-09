<?php

declare(strict_types=1);

namespace WordAvatars\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Theme {
	/**
	 * @param array<string, mixed> $data Decoded theme.json contents.
	 */
	private function __construct(
		private readonly string $slug,
		private readonly array $data,
		private readonly string $dir
	) {
	}

	public static function from_json( string $slug, string $dir ): self {
		$data = json_decode( (string) file_get_contents( $dir . '/theme.json' ), true, 512, JSON_THROW_ON_ERROR );

		return new self( $slug, $data, $dir );
	}

	public function slug(): string {
		return $this->slug;
	}

	public function name(): string {
		return (string) $this->data['name'];
	}

	public function description(): string {
		return (string) $this->data['description'];
	}

	/** @return array{width: int, height: int, viewBox: string, shell: string} */
	public function svg_meta(): array {
		return $this->data['svg'];
	}

	/** @return array<string, array<string, mixed>> */
	public function parts(): array {
		return $this->data['parts'];
	}

	/** @return list<string> */
	public function part_types(): array {
		return array_keys( $this->data['parts'] );
	}

	public function has_part_type( string $type ): bool {
		return isset( $this->data['parts'][ $type ] );
	}

	/** @return array<string, array<string, mixed>> */
	public function colors(): array {
		return $this->data['colors'];
	}

	public function has_color( string $key ): bool {
		return isset( $this->data['colors'][ $key ] );
	}

	public function default_color( string $key ): string {
		return (string) $this->data['colors'][ $key ]['default'];
	}

	public function shell_path(): string {
		return $this->dir . '/' . $this->data['svg']['shell'];
	}

	public function part_svg_path( string $type, string $value ): string {
		return $this->dir . '/parts/' . $type . '/' . $value . '.svg';
	}

	public function has_part_value( string $type, string $value ): bool {
		return file_exists( $this->part_svg_path( $type, $value ) );
	}

	/** @return list<string> Sorted option keys available for a part type. */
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
