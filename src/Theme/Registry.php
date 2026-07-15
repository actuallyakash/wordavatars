<?php
/**
 * Theme discovery and lookup.
 *
 * @package WordAvatars
 */

declare(strict_types=1);

namespace WordAvatars\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Discovers themes under assets/themes/ and holds them for lookup.
 */
final class Registry {
	/**
	 * Loaded themes, keyed by slug.
	 *
	 * @var array<string, Theme>
	 */
	private array $themes = [];

	/**
	 * Whether discovery has run for this instance.
	 *
	 * @var bool
	 */
	private bool $loaded = false;

	/**
	 * All discovered themes, keyed by slug.
	 *
	 * @return array<string, Theme>
	 */
	public function all(): array {
		$this->load();

		return $this->themes;
	}

	/**
	 * A single theme by slug, or null when unknown.
	 *
	 * @param string $slug Theme slug.
	 */
	public function get( string $slug ): ?Theme {
		$this->load();

		return $this->themes[ $slug ] ?? null;
	}

	/**
	 * Slug of the theme used when none is specified.
	 */
	public function default_slug(): string {
		return 'avataaars';
	}

	/**
	 * Discovers themes on first access.
	 */
	private function load(): void {
		if ( $this->loaded ) {
			return;
		}

		$base = WORDAVATARS_DIR . '/assets/themes';

		foreach ( glob( $base . '/*', GLOB_ONLYDIR ) ?: [] as $dir ) {
			$slug = basename( $dir );

			if ( file_exists( $dir . '/theme.json' ) ) {
				$this->themes[ $slug ] = Theme::from_json( $slug, $dir );
			}
		}

		$this->loaded = true;
	}
}
